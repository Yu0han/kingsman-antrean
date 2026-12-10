<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\PaymentService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentController extends Controller
{
    public function __construct(private PaymentService $payments, private WhatsAppService $wa) {}

    public function show(Ticket $ticket)
    {
        $ticket->load('branch', 'service', 'barber');
        if ($ticket->status !== 'pending_payment') {
            return redirect()->route('ticket.show', $ticket);
        }

        return view('public.payment', ['t' => $ticket, 'driver' => $this->payments->driver()]);
    }

    public function start(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->status === 'pending_payment', 403);
        $data = $request->validate(['option' => ['required', 'in:dp,full']]);
        try {
            $url = $this->payments->start($ticket, $data['option']);
        } catch (Throwable $e) {
            Log::error($e->getMessage());

            return back()->withErrors(['option' => 'Pembayaran online sedang bermasalah. Coba lagi sebentar atau hubungi kasir.']);
        }
        $this->wa->sendForTicket($ticket->fresh(), 'booking_pending');

        return $url ? redirect()->away($url) : redirect()->route('payment.manual', $ticket);
    }

    public function manual(Ticket $ticket)
    {
        abort_unless($ticket->status === 'pending_payment' && $ticket->payment_option, 404);

        return view('public.payment-manual', ['t' => $ticket->load('branch', 'service'), 'bank' => config('kingsman.payment.manual')]);
    }

    public function uploadProof(Request $request, Ticket $ticket)
    {
        abort_unless($ticket->status === 'pending_payment' && $ticket->payment_status === 'pending', 403);
        $request->validate(['proof' => ['required', 'image', 'max:4096']], ['proof.required' => 'Unggah foto bukti transfer.']);
        $path = $request->file('proof')->store('bukti', 'local');
        $ticket->update(['payment_proof_path' => $path, 'payment_status' => 'review']);

        return redirect()->route('ticket.show', $ticket)->with('info', 'Bukti pembayaran terkirim. Kasir akan memverifikasi, lalu kamu dapat konfirmasi lewat WhatsApp.');
    }

    public function midtransWebhook(Request $request)
    {
        $ok = $this->payments->handleMidtrans($request->all());

        return response()->json(['ok' => $ok], $ok ? 200 : 403);
    }
}
