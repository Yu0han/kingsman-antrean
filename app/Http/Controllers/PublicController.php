<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\BookingService;
use App\Services\QueueService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PublicController extends Controller
{
    public function __construct(
        private QueueService $queue,
        private BookingService $booking,
        private WhatsAppService $wa,
    ) {}

    public function home()
    {
        $branches = Branch::where('is_active', true)->orderBy('sort')->get();

        return view('public.home', [
            'branches' => $branches,
            'summaries' => $branches->mapWithKeys(fn ($b) => [$b->id => $this->queue->branchSummary($b)]),
        ]);
    }

    public function status()
    {
        return Branch::where('is_active', true)->get()
            ->mapWithKeys(fn ($b) => [$b->slug => $this->queue->branchSummary($b)]);
    }

    public function form(Request $request, Branch $branch)
    {
        abort_unless($branch->is_active, 404);
        $mode = $request->query('mode') === 'booking' && $branch->booking_enabled ? 'booking' : 'queue';
        if ($mode === 'queue' && ! $branch->queue_enabled && $branch->booking_enabled) {
            $mode = 'booking';
        }

        return view('public.form', [
            'branch' => $branch,
            'branches' => Branch::where('is_active', true)->orderBy('sort')->get(),
            'mode' => $mode,
            'services' => Service::where('is_active', true)->orderBy('sort')->get(),
            'barbers' => $branch->activeBarbers,
            'dates' => $this->booking->dates($branch),
            'summary' => $this->queue->branchSummary($branch),
        ]);
    }

    private function cleanPhone(Request $request): void
    {
        if ($request->filled('customer_phone')) {
            $request->merge(['customer_phone' => preg_replace('/[\s\-().]/', '', $request->input('customer_phone'))]);
        }
    }

    private function customerRules(): array
    {
        return [
            'customer_name' => ['required', 'string', 'max:60'],
            'customer_phone' => ['required', 'regex:/^(\+?62|0)?8[0-9]{7,12}$/'],
            'wa_opt_in' => ['nullable', 'boolean'],
        ];
    }

    private function messages(): array
    {
        return [
            'customer_phone.regex' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890',
            'customer_name.required' => 'Nama wajib diisi.',
            'customer_phone.required' => 'Nomor WhatsApp wajib diisi.',
            'service_id.required' => 'Pilih layanan dulu.',
            'barber_id.required' => 'Pilih kapster dulu.',
            'slot.required' => 'Pilih jam dulu.',
        ];
    }

    public function storeQueue(Request $request, Branch $branch)
    {
        abort_unless($branch->is_active && $branch->queue_enabled, 404);
        $this->cleanPhone($request);
        $data = $request->validate([
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'barber_id' => ['nullable', Rule::exists('barbers', 'id')->where('branch_id', $branch->id)->where('is_active', true)],
            ...$this->customerRules(),
        ], $this->messages());

        [, $close] = $branch->hoursFor(now());
        if (now()->gte($close->copy()->subMinutes(15))) {
            return back()->withInput()->withErrors(['service_id' => 'Maaf, antrean online hari ini sudah ditutup. Silakan datang besok atau booking jam.']);
        }

        $phone = normalize_phone($data['customer_phone']);
        $existing = Ticket::where('branch_id', $branch->id)->today()
            ->where('customer_phone', $phone)
            ->whereIn('status', ['waiting', 'called', 'serving'])
            ->where('type', Ticket::TYPE_ONLINE)
            ->first();
        if ($existing) {
            return redirect()->route('ticket.show', $existing)->with('info', 'Kamu sudah punya nomor antrean aktif di cabang ini.');
        }

        $ticket = $this->queue->create($branch, [
            'type' => Ticket::TYPE_ONLINE,
            'service' => Service::findOrFail($data['service_id']),
            'barber_id' => $data['barber_id'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'wa_opt_in' => $request->boolean('wa_opt_in'),
        ]);
        $this->wa->sendForTicket($ticket, 'queue_created');
        $this->queue->afterChange($branch);

        return redirect()->route('ticket.show', $ticket);
    }

    public function slots(Request $request, Branch $branch)
    {
        $data = $request->validate([
            'barber_id' => ['required', Rule::exists('barbers', 'id')->where('branch_id', $branch->id)],
            'service_id' => ['required', 'exists:services,id'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'ignore' => ['nullable', 'string'],
        ]);
        $ignore = isset($data['ignore']) ? Ticket::where('code', $data['ignore'])->value('id') : null;

        return $this->booking->slots(
            $branch,
            $branch->barbers()->findOrFail($data['barber_id']),
            Service::findOrFail($data['service_id']),
            Carbon::parse($data['date']),
            $ignore,
        );
    }

    public function storeBooking(Request $request, Branch $branch)
    {
        abort_unless($branch->is_active && $branch->booking_enabled, 404);
        $this->cleanPhone($request);
        $data = $request->validate([
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)],
            'barber_id' => ['required', Rule::exists('barbers', 'id')->where('branch_id', $branch->id)->where('is_active', true)],
            'date' => ['required', 'date', 'after_or_equal:today', 'before:'.today()->addDays($branch->booking_days_ahead)->toDateString()],
            'slot' => ['required', 'date_format:H:i'],
            ...$this->customerRules(),
        ], $this->messages());

        $service = Service::findOrFail($data['service_id']);
        $barber = $branch->barbers()->findOrFail($data['barber_id']);
        $at = Carbon::parse($data['date'].' '.$data['slot']);

        $ticket = cache()->lock('booking-'.$barber->id, 10)->block(5, function () use ($branch, $barber, $service, $at, $data, $request) {
            if (! $this->booking->isAvailable($branch, $barber, $service, $at)) {
                return null;
            }
            $t = $this->queue->create($branch, [
                'type' => Ticket::TYPE_BOOKING,
                'service' => $service,
                'barber_id' => $barber->id,
                'scheduled_at' => $at,
                'status' => 'pending_payment',
                'customer_name' => $data['customer_name'],
                'customer_phone' => $data['customer_phone'],
                'wa_opt_in' => $request->boolean('wa_opt_in'),
            ]);
            $t->update(['payment_status' => 'pending', 'payment_expires_at' => now()->addMinutes(config('kingsman.payment.expire_minutes'))]);

            return $t;
        });

        if (! $ticket) {
            return back()->withInput()->withErrors(['slot' => 'Maaf, jam itu baru saja diambil orang lain. Pilih jam lain ya.']);
        }

        return redirect()->route('payment.show', $ticket);
    }

    public function ticket(Ticket $ticket)
    {
        $ticket->load('branch', 'service', 'barber', 'servedBy');

        return view('public.ticket', ['t' => $ticket, ...$this->ticketState($ticket)]);
    }

    public function ticketStatus(Ticket $ticket)
    {
        $ticket->load('branch', 'service', 'barber');
        $s = $this->ticketState($ticket);

        return [
            'status' => $ticket->status,
            'status_label' => $ticket->statusLabel(),
            'ahead' => $s['position']['ahead'],
            'minutes' => $s['position']['minutes'],
            'eta' => $s['eta'],
            'now_serving' => $s['nowServing'],
            'progress' => $s['progress'],
        ];
    }

    private function ticketState(Ticket $t): array
    {
        $isToday = $t->queue_date->isToday();
        $list = $isToday ? $this->queue->waitingList($t->branch) : collect();
        $pos = $isToday ? $this->queue->positionOf($t, $list) : ['ahead' => 0, 'minutes' => 0];
        $lastServing = Ticket::where('branch_id', $t->branch_id)->today()
            ->whereIn('status', ['serving', 'done'])->where('type', '!=', Ticket::TYPE_BOOKING)
            ->orderByDesc('started_at')->value('label');
        $initialAhead = max(1, $pos['ahead'] + 1);

        return [
            'position' => $pos,
            'eta' => $t->isBooking() ? $t->scheduled_at?->format('H.i') : now()->addMinutes($pos['minutes'])->format('H.i'),
            'nowServing' => $lastServing ?? '–',
            'progress' => in_array($t->status, ['serving', 'done', 'called'], true) ? 100 : (int) round(100 / $initialAhead),
        ];
    }

    public function cancel(Ticket $ticket)
    {
        abort_unless(in_array($ticket->status, ['waiting', 'called', 'pending_payment'], true), 403);
        abort_if($ticket->isBooking() && $ticket->payment_status === 'paid', 403, 'Booking yang sudah dibayar tidak bisa dibatalkan sendiri.');
        $this->queue->cancel($ticket, 'Dibatalkan pelanggan');

        return redirect()->route('ticket.show', $ticket)->with('info', 'Antrean dibatalkan.');
    }

    public function rescheduleForm(Ticket $ticket)
    {
        abort_unless($ticket->canReschedule(), 403);

        return view('public.reschedule', [
            't' => $ticket->load('branch', 'service', 'barber'),
            'dates' => $this->booking->dates($ticket->branch),
        ]);
    }

    public function reschedule(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->canReschedule(), 403);
        $data = $request->validate([
            'date' => ['required', 'date', 'after_or_equal:today'],
            'slot' => ['required', 'date_format:H:i'],
        ], $this->messages());
        $at = Carbon::parse($data['date'].' '.$data['slot']);
        $ok = cache()->lock('booking-'.$ticket->barber_id, 10)->block(5, function () use ($ticket, $at) {
            if (! $this->booking->isAvailable($ticket->branch, $ticket->barber, $ticket->service, $at, $ticket->id)) {
                return false;
            }
            $ticket->update([
                'scheduled_at' => $at, 'sort_at' => $at, 'queue_date' => $at->toDateString(),
                'reschedule_count' => $ticket->reschedule_count + 1,
            ]);

            return true;
        });
        if (! $ok) {
            return back()->withErrors(['slot' => 'Jam itu sudah tidak tersedia.']);
        }
        $this->wa->sendForTicket($ticket->fresh(), 'booking_rescheduled');

        return redirect()->route('ticket.show', $ticket)->with('info', 'Jadwal berhasil dipindah.');
    }
}
