<?php

namespace App\Services;

use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Ticket;
use Illuminate\Support\Carbon;

class BookingService
{
    /** Tandai booking yang tidak dibayar tepat waktu sebagai kedaluwarsa (melepas slot). */
    public function expireUnpaid(): int
    {
        return Ticket::where('status', 'pending_payment')
            ->where('payment_status', 'pending')
            ->where('payment_expires_at', '<', now())
            ->update(['status' => 'expired', 'payment_status' => 'expired']);
    }

    /** Daftar tanggal yang bisa dibooking. */
    public function dates(Branch $branch): array
    {
        $out = [];
        for ($i = 0; $i < $branch->booking_days_ahead; $i++) {
            $out[] = today()->addDays($i);
        }

        return $out;
    }

    /** @return array<int, array{time:string, available:bool}> */
    public function slots(Branch $branch, Barber $barber, Service $service, Carbon $date, ?int $ignoreTicketId = null): array
    {
        $this->expireUnpaid();
        [$open, $close] = $branch->hoursFor($date);
        $minStart = now()->addMinutes(30);

        $taken = Ticket::with('service')
            ->where('barber_id', $barber->id)
            ->where('type', Ticket::TYPE_BOOKING)
            ->whereDate('scheduled_at', $date)
            ->whereIn('status', Ticket::HOLDS_SLOT)
            ->when($ignoreTicketId, fn ($q) => $q->where('id', '!=', $ignoreTicketId))
            ->get()
            ->map(fn ($t) => [$t->scheduled_at, $t->scheduled_at->copy()->addMinutes($t->service->duration_minutes)]);

        $slots = [];
        for ($start = $open->copy(); $start->copy()->addMinutes($service->duration_minutes)->lte($close); $start->addMinutes($branch->slot_minutes)) {
            $end = $start->copy()->addMinutes($service->duration_minutes);
            $clash = $taken->contains(fn ($r) => $start->lt($r[1]) && $end->gt($r[0]));
            $slots[] = [
                'time' => $start->format('H:i'),
                'available' => ! $clash && $start->gte($minStart),
            ];
        }

        return $slots;
    }

    public function isAvailable(Branch $branch, Barber $barber, Service $service, Carbon $at, ?int $ignoreTicketId = null): bool
    {
        foreach ($this->slots($branch, $barber, $service, $at->copy()->startOfDay(), $ignoreTicketId) as $s) {
            if ($s['time'] === $at->format('H:i')) {
                return $s['available'];
            }
        }

        return false;
    }
}
