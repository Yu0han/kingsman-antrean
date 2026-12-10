<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PicksBranch;
use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Ticket;
use App\Services\PaymentService;
use App\Services\QueueService;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class QueueController extends Controller
{
    use PicksBranch;

    public function __construct(private QueueService $queue, private PaymentService $payments, private WhatsAppService $wa) {}

    private function data(Request $request): array
    {
        $branch = $this->branch($request);
        $today = Ticket::where('branch_id', $branch->id)->today();
        $list = $this->queue->waitingList($branch);

        return [
            'branch' => $branch,
            'branches' => $request->user()->allowedBranches(),
            'waiting' => $list,
            'serving' => $this->queue->serving($branch)->keyBy('served_by_id'),
            'barbers' => $branch->activeBarbers,
            'services' => Service::where('is_active', true)->orderBy('sort')->get(),
            'stats' => [
                'waiting' => $list->count(),
                'serving' => (clone $today)->where('status', 'serving')->count(),
                'done' => (clone $today)->where('status', 'done')->count(),
                'avg_wait' => (int) round((clone $today)->whereNotNull('started_at')->where('type', '!=', 'booking')->get()
                    ->avg(fn ($t) => $t->created_at->diffInMinutes($t->started_at)) ?? 0),
                'revenue' => (int) (clone $today)->where('status', 'done')->sum('final_price')
                    + (int) Ticket::where('branch_id', $branch->id)->where('status', 'no_show')->whereDate('queue_date', today())->sum('amount_paid'),
            ],
            'needsReview' => Ticket::where('branch_id', $branch->id)->where('payment_status', 'review')->count(),
        ];
    }

    public function index(Request $request)
    {
        return view('admin.dashboard', $this->data($request));
    }

    public function live(Request $request)
    {
        return view('admin.partials.live', $this->data($request));
    }

    public function walkin(Request $request)
    {
        $branch = $this->branch($request);
        if ($request->filled('customer_phone')) {
            $request->merge(['customer_phone' => preg_replace('/[\s\-().]/', '', $request->input('customer_phone'))]);
        }
        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'barber_id' => ['nullable', Rule::exists('barbers', 'id')->where('branch_id', $branch->id)],
            'customer_name' => ['nullable', 'string', 'max:60'],
            'customer_phone' => ['nullable', 'regex:/^(\+?62|0)?8[0-9]{7,12}$/'],
        ]);
        $t = $this->queue->create($branch, [
            'type' => Ticket::TYPE_WALKIN,
            'service' => Service::findOrFail($data['service_id']),
            'barber_id' => $data['barber_id'] ?? null,
            'customer_name' => ($data['customer_name'] ?? null) ?: 'Pelanggan',
            'customer_phone' => $data['customer_phone'] ?? null,
            'wa_opt_in' => ! empty($data['customer_phone']),
        ]);
        $this->wa->sendForTicket($t, 'queue_created');

        return back()->with('ok', "Walk-in ditambahkan: {$t->label}");
    }

    public function action(Request $request, Ticket $ticket, string $action)
    {
        $this->authorizeTicket($request, $ticket);
        $ticket->load('branch', 'service');

        match ($action) {
            'call' => $this->queue->call($ticket),
            'start' => $this->queue->start($ticket, $ticket->branch->barbers()->findOrFail($request->integer('barber_id') ?: $ticket->barber_id)),
            'finish' => $this->queue->finish($ticket, $request->filled('final_price') ? $request->integer('final_price') : null),
            'skip' => $this->queue->skip($ticket),
            'requeue' => $this->queue->requeue($ticket),
            'cancel' => $this->queue->cancel($ticket, 'Dibatalkan kasir'),
            'noshow' => $this->queue->noShow($ticket),
            'paid' => $this->payments->markPaid($ticket, $ticket->payment_method ?? 'manual'),
            'reject' => $this->payments->reject($ticket),
            default => abort(404),
        };

        return back()->with('ok', "{$ticket->label}: {$ticket->fresh()->statusLabel()}");
    }

    public function proof(Request $request, Ticket $ticket)
    {
        $this->authorizeTicket($request, $ticket);
        abort_unless($ticket->payment_proof_path && Storage::disk('local')->exists($ticket->payment_proof_path), 404);

        return Storage::disk('local')->response($ticket->payment_proof_path);
    }

    public function history(Request $request)
    {
        $branch = $this->branch($request);
        $date = $request->date('date') ?? today();

        return view('admin.history', [
            'branch' => $branch,
            'branches' => $request->user()->allowedBranches(),
            'date' => $date,
            'tickets' => Ticket::with('service', 'barber', 'servedBy')
                ->where('branch_id', $branch->id)->whereDate('queue_date', $date)
                ->orderBy('sort_at')->get(),
        ]);
    }

    public function bookings(Request $request)
    {
        $branch = $this->branch($request);

        return view('admin.bookings', [
            'branch' => $branch,
            'branches' => $request->user()->allowedBranches(),
            'review' => Ticket::with('service', 'barber')->where('branch_id', $branch->id)->where('payment_status', 'review')->orderBy('scheduled_at')->get(),
            'upcoming' => Ticket::with('service', 'barber')->where('branch_id', $branch->id)->where('type', 'booking')
                ->where('scheduled_at', '>=', today())
                ->whereIn('status', ['pending_payment', 'waiting', 'called', 'serving'])
                ->orderBy('scheduled_at')->get(),
        ]);
    }
}
