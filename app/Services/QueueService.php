<?php

namespace App\Services;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Ticket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QueueService
{
    public function __construct(private WhatsAppService $wa) {}

    /** Buat tiket baru dengan nomor urut per cabang/hari/jenis. */
    public function create(Branch $branch, array $data): Ticket
    {
        $type = $data['type'];
        $date = isset($data['scheduled_at']) ? Carbon::parse($data['scheduled_at'])->startOfDay() : today();

        return DB::transaction(function () use ($branch, $data, $type, $date) {
            $last = Ticket::where('branch_id', $branch->id)
                ->whereDate('queue_date', $date)
                ->where('type', $type)
                ->lockForUpdate()
                ->max('number');
            $number = ((int) $last) + 1;

            return Ticket::create([
                'code' => (string) Str::uuid(),
                'branch_id' => $branch->id,
                'service_id' => $data['service']->id,
                'barber_id' => $data['barber_id'] ?? null,
                'type' => $type,
                'queue_date' => $date->toDateString(),
                'number' => $number,
                'label' => Ticket::PREFIX[$type].'-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'customer_name' => $data['customer_name'],
                'customer_phone' => normalize_phone($data['customer_phone'] ?? null),
                'wa_opt_in' => (bool) ($data['wa_opt_in'] ?? false),
                'status' => $data['status'] ?? 'waiting',
                'scheduled_at' => $data['scheduled_at'] ?? null,
                'sort_at' => $data['scheduled_at'] ?? now(),
                'price' => $data['service']->price,
            ]);
        });
    }

    /** Tiket yang masih menunggu hari ini, urut sesuai giliran. */
    public function waitingList(Branch $branch): Collection
    {
        return Ticket::with('service', 'barber')
            ->where('branch_id', $branch->id)
            ->today()
            ->whereIn('status', Ticket::ACTIVE)
            ->orderBy('sort_at')
            ->orderBy('id')
            ->get();
    }

    public function serving(Branch $branch): Collection
    {
        return Ticket::with('service', 'servedBy')
            ->where('branch_id', $branch->id)
            ->today()
            ->where('status', 'serving')
            ->get();
    }

    /**
     * Posisi & perkiraan waktu tunggu (menit) untuk satu tiket.
     * Antrean "siapa saja": dibagi jumlah kapster aktif. Kapster tertentu: hanya antrean kapster itu.
     */
    public function positionOf(Ticket $ticket, ?Collection $list = null): array
    {
        $list ??= $this->waitingList($ticket->branch);
        $ahead = $list->takeWhile(fn (Ticket $t) => $t->id !== $ticket->id);
        if (! $list->contains('id', $ticket->id)) {
            return ['ahead' => 0, 'minutes' => 0];
        }

        $branch = $ticket->branch;
        $barbers = max(1, $branch->activeBarbers()->count());

        if ($ticket->barber_id) {
            $relevant = $ahead->filter(fn ($t) => $t->barber_id === $ticket->barber_id);
            $servingMin = $this->remainingServing($branch, $ticket->barber_id);
            $minutes = $relevant->sum(fn ($t) => $t->service->duration_minutes) + $servingMin;
        } else {
            $relevant = $ahead;
            $minutes = (int) ceil(($ahead->sum(fn ($t) => $t->service->duration_minutes) + $this->remainingServing($branch)) / $barbers);
        }

        return ['ahead' => $ahead->count(), 'minutes' => (int) $minutes];
    }

    private function remainingServing(Branch $branch, ?int $barberId = null): int
    {
        return (int) $this->serving($branch)
            ->when($barberId, fn ($c) => $c->where('served_by_id', $barberId))
            ->sum(function (Ticket $t) {
                $end = $t->started_at?->copy()->addMinutes($t->service->duration_minutes);

                return $end && $end->isFuture() ? now()->diffInMinutes($end) : 0;
            });
    }

    /** Ringkasan untuk halaman depan & dashboard. */
    public function branchSummary(Branch $branch): array
    {
        $list = $this->waitingList($branch);
        $nowWaiting = $list->filter(fn ($t) => ! $t->isBooking() || $t->scheduled_at->lte(now()->addMinutes(30)));
        $barbers = max(1, $branch->activeBarbers()->count());
        $minutes = (int) ceil(($nowWaiting->sum(fn ($t) => $t->service->duration_minutes) + $this->remainingServing($branch)) / $barbers);

        return [
            'waiting' => $nowWaiting->count(),
            'serving' => $this->serving($branch)->count(),
            'minutes' => $minutes,
            'open' => $branch->isOpenNow(),
        ];
    }

    // ---- Aksi kasir ----

    public function call(Ticket $t): void
    {
        $t->update(['status' => 'called', 'called_at' => now()]);
        $this->wa->sendForTicket($t, 'called');
    }

    public function start(Ticket $t, Barber $barber): void
    {
        $t->update(['status' => 'serving', 'started_at' => now(), 'served_by_id' => $barber->id, 'called_at' => $t->called_at ?? now()]);
        $this->afterChange($t->branch);
    }

    public function finish(Ticket $t, ?int $finalPrice = null): void
    {
        $t->update(['status' => 'done', 'finished_at' => now(), 'final_price' => $finalPrice ?? $t->price]);
        $this->afterChange($t->branch);
    }

    public function skip(Ticket $t): void
    {
        $t->update(['status' => 'skipped']);
        $this->afterChange($t->branch);
    }

    /** Pelanggan yang dilewati datang lagi: masuk ke belakang antrean. */
    public function requeue(Ticket $t): void
    {
        $t->update(['status' => 'waiting', 'sort_at' => now(), 'notified_near_at' => null]);
    }

    public function cancel(Ticket $t, string $reason = 'Dibatalkan'): void
    {
        $t->update(['status' => 'cancelled', 'cancel_reason' => $reason]);
        $this->afterChange($t->branch);
    }

    /** Booking tidak datang: DP tidak dikembalikan. */
    public function noShow(Ticket $t): void
    {
        $t->update(['status' => 'no_show']);
        $this->afterChange($t->branch);
    }

    /** Kirim WA "giliran sudah dekat" ke tiket yang posisinya sudah dekat. */
    public function afterChange(Branch $branch): void
    {
        $list = $this->waitingList($branch);
        foreach ($list as $t) {
            if ($t->notified_near_at || ! $t->wa_opt_in || $t->isBooking() || $t->status !== 'waiting') {
                continue;
            }
            $pos = $this->positionOf($t, $list);
            if ($pos['ahead'] <= $branch->notify_when_ahead) {
                $t->update(['notified_near_at' => now()]);
                $this->wa->sendForTicket($t, 'near_turn');
            }
        }
    }
}
