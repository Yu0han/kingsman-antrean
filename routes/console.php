<?php

use App\Models\Ticket;
use App\Services\BookingService;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Lepas slot booking yang tidak dibayar tepat waktu.
Artisan::command('kingsman:expire-payments', function (BookingService $booking) {
    $this->info('Kedaluwarsa: '.$booking->expireUnpaid());
})->purpose('Tandai booking belum dibayar sebagai kedaluwarsa');

// Kirim pengingat WA sebelum jadwal booking.
Artisan::command('kingsman:booking-reminders', function (WhatsAppService $wa) {
    $minutes = config('kingsman.whatsapp.booking_reminder_minutes');
    $tickets = Ticket::with('branch', 'service', 'barber')
        ->where('type', Ticket::TYPE_BOOKING)
        ->where('status', 'waiting')
        ->whereNull('notified_near_at')
        ->whereBetween('scheduled_at', [now(), now()->addMinutes($minutes)])
        ->get();
    foreach ($tickets as $t) {
        $t->update(['notified_near_at' => now()]);
        $wa->sendForTicket($t, 'booking_reminder');
    }
    $this->info('Pengingat terkirim: '.$tickets->count());
})->purpose('Kirim pengingat booking lewat WhatsApp');

// Tutup antrean yang tersisa di akhir hari.
Artisan::command('kingsman:close-day', function () {
    $n = Ticket::whereDate('queue_date', '<', today())->whereIn('status', ['waiting', 'called'])
        ->get()->each(fn ($t) => $t->update(['status' => $t->type === Ticket::TYPE_BOOKING ? 'no_show' : 'skipped']))->count();
    $this->info('Ditutup: '.$n);
})->purpose('Tutup tiket hari sebelumnya yang belum selesai');

Schedule::command('kingsman:expire-payments')->everyMinute();
Schedule::command('kingsman:booking-reminders')->everyFiveMinutes();
Schedule::command('kingsman:close-day')->dailyAt('03:00');
