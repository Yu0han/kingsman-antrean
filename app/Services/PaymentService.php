<?php

namespace App\Services;

use App\Models\Ticket;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class PaymentService
{
    public function __construct(private WhatsAppService $wa) {}

    public function driver(): string
    {
        return config('kingsman.payment.driver');
    }

    /** Pelanggan memilih DP atau bayar penuh. Mengembalikan URL tujuan (Midtrans) atau null (manual). */
    public function start(Ticket $t, string $option): ?string
    {
        $amount = $option === 'dp' ? min($t->branch->dp_amount, $t->price) : $t->price;

        $t->update([
            'payment_option' => $option,
            'amount_due' => $amount,
            'payment_status' => 'pending',
            'payment_method' => $this->driver(),
            'payment_expires_at' => now()->addMinutes(config('kingsman.payment.expire_minutes')),
        ]);

        if ($this->driver() !== 'midtrans') {
            return null;
        }

        $orderId = 'KM-'.$t->id.'-'.now()->format('YmdHis');
        $res = Http::withBasicAuth((string) config('kingsman.payment.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(15)
            ->post($this->midtransBase().'/snap/v1/transactions', [
                'transaction_details' => ['order_id' => $orderId, 'gross_amount' => $amount],
                'item_details' => [[
                    'id' => 'svc-'.$t->service_id,
                    'price' => $amount,
                    'quantity' => 1,
                    'name' => mb_substr(($option === 'dp' ? 'DP ' : '').$t->service->name.' '.$t->label, 0, 50),
                ]],
                'customer_details' => ['first_name' => $t->customer_name, 'phone' => $t->customer_phone],
                'expiry' => ['unit' => 'minute', 'duration' => config('kingsman.payment.expire_minutes')],
                'callbacks' => ['finish' => route('ticket.show', $t)],
            ]);

        if (! $res->successful() || ! $res->json('redirect_url')) {
            throw new RuntimeException('Gagal membuat pembayaran: '.$res->body());
        }

        $t->update(['payment_ref' => $orderId, 'payment_redirect_url' => $res->json('redirect_url')]);

        return $res->json('redirect_url');
    }

    private function midtransBase(): string
    {
        return config('kingsman.payment.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    /** Webhook notifikasi Midtrans. */
    public function handleMidtrans(array $p): bool
    {
        $key = (string) config('kingsman.payment.midtrans.server_key');
        $expected = hash('sha512', ($p['order_id'] ?? '').($p['status_code'] ?? '').($p['gross_amount'] ?? '').$key);
        if (! $key || ! hash_equals($expected, (string) ($p['signature_key'] ?? ''))) {
            return false;
        }

        $t = Ticket::where('payment_ref', $p['order_id'])->first();
        if (! $t) {
            return true;
        }

        $status = $p['transaction_status'] ?? '';
        $fraud = $p['fraud_status'] ?? 'accept';
        if (in_array($status, ['settlement', 'capture'], true) && $fraud === 'accept') {
            if ((int) round((float) $p['gross_amount']) >= $t->amount_due) {
                $this->markPaid($t, $p['payment_type'] ?? 'midtrans');
            }
        } elseif (in_array($status, ['expire', 'cancel', 'deny', 'failure'], true) && $t->payment_status !== 'paid') {
            $t->update(['status' => 'expired', 'payment_status' => 'expired']);
        }

        return true;
    }

    public function markPaid(Ticket $t, ?string $method = null): void
    {
        if ($t->payment_status === 'paid') {
            return;
        }
        $t->update([
            'payment_status' => 'paid',
            'amount_paid' => $t->amount_due,
            'paid_at' => now(),
            'payment_method' => $method ?? $t->payment_method,
            'status' => in_array($t->status, ['pending_payment', 'expired'], true) ? 'waiting' : $t->status,
        ]);
        $this->wa->sendForTicket($t->fresh(), 'booking_confirmed');
    }

    public function reject(Ticket $t): void
    {
        $t->update(['payment_status' => 'failed', 'status' => 'cancelled', 'cancel_reason' => 'Bukti pembayaran ditolak']);
        $this->wa->sendForTicket($t, 'payment_rejected');
    }
}
