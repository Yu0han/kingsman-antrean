<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\WhatsappLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    public function sendForTicket(Ticket $ticket, string $event): void
    {
        if (! $ticket->wa_opt_in || ! $ticket->customer_phone) {
            return;
        }
        $message = $this->template($ticket, $event);
        if ($message) {
            $this->send($ticket->customer_phone, $message, $event, $ticket->id);
        }
    }

    public function send(string $phone, string $message, string $event = 'manual', ?int $ticketId = null): bool
    {
        $driver = config('kingsman.whatsapp.driver');
        $success = false;
        $response = null;

        try {
            if ($driver === 'fonnte' && config('kingsman.whatsapp.fonnte_token')) {
                $res = Http::timeout(8)
                    ->withHeaders(['Authorization' => config('kingsman.whatsapp.fonnte_token')])
                    ->asForm()
                    ->post('https://api.fonnte.com/send', [
                        'target' => (string) $phone,
                        'message' => $message,
                        'countryCode' => '62',
                    ]);
                $response = $res->body();
                $success = $res->ok() && (bool) $res->json('status');
            } else {
                Log::info("[WA:{$event}] ke {$phone}\n{$message}");
                $response = 'driver=log (tidak dikirim)';
                $success = true;
            }
        } catch (Throwable $e) {
            $response = $e->getMessage();
        }

        WhatsappLog::create([
            'ticket_id' => $ticketId,
            'phone' => $phone,
            'event' => $event,
            'message' => $message,
            'success' => $success,
            'response' => mb_substr((string) $response, 0, 2000),
        ]);

        return $success;
    }

    public function template(Ticket $t, string $event): ?string
    {
        $t->loadMissing('branch', 'service', 'barber');
        $brand = config('kingsman.brand');
        $link = route('ticket.show', $t);
        $branch = $t->branch->name;

        return match ($event) {
            'queue_created' => "Halo {$t->customer_name}, nomor antreanmu di *{$branch}* adalah *{$t->label}*.\n\nLayanan: {$t->service->name}\nKapster: {$t->barberLabel()}\n\nPantau posisi antrean di sini:\n{$link}\n\nKami kabari lagi saat giliranmu sudah dekat. — {$brand}",
            'near_turn' => "Halo {$t->customer_name}, giliranmu (*{$t->label}*) di *{$branch}* sudah dekat. Silakan menuju cabang sekarang ya.\n\nStatus: {$link}",
            'called' => "*{$t->label}* dipanggil! {$t->customer_name}, silakan ke kursi kapster di *{$branch}* sekarang.",
            'booking_pending' => "Halo {$t->customer_name}, booking kamu di *{$branch}* untuk ".$this->when($t)." sudah kami terima. Selesaikan pembayaran ".rupiah($t->amount_due)." sebelum ".$t->payment_expires_at?->format('H.i')." WITA agar jadwal tidak hangus.\n\n{$link}",
            'booking_confirmed' => "Booking dikonfirmasi ✅\n\n*{$branch}*\n".$this->when($t)."\nLayanan: {$t->service->name}\nKapster: {$t->barberLabel()}\nKode: *{$t->label}*\nSudah dibayar: ".rupiah($t->amount_paid).($t->remainingToPay() > 0 ? "\nSisa bayar di kasir: ".rupiah($t->remainingToPay()) : '')."\n\nToleransi telat {$t->branch->late_tolerance_minutes} menit. ".($t->payment_option === 'dp' ? 'DP hangus jika tidak datang.' : 'Berhalangan? Kamu bisa ganti jadwal 1x lewat link ini paling lambat '.$t->branch->reschedule_min_hours.' jam sebelumnya.')."\n{$link}",
            'booking_reminder' => "Pengingat: {$t->customer_name}, jadwal cukurmu di *{$branch}* hari ini jam *".$t->scheduled_at->format('H.i')."* WITA bersama {$t->barberLabel()}. Sampai jumpa! \n{$link}",
            'booking_rescheduled' => "Jadwal booking kamu sudah dipindah ke ".$this->when($t)." di *{$branch}*.\n{$link}",
            'payment_rejected' => "Maaf {$t->customer_name}, bukti pembayaran booking {$t->label} belum bisa kami verifikasi sehingga booking dibatalkan. Hubungi kasir {$branch} bila ada pertanyaan.",
            default => null,
        };
    }

    private function when(Ticket $t): string
    {
        return $t->scheduled_at
            ? $t->scheduled_at->locale('id')->translatedFormat('l, j F Y').' jam '.$t->scheduled_at->format('H.i').' WITA'
            : '';
    }
}
