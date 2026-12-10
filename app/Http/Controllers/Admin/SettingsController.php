<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Barber;
use App\Models\Branch;
use App\Models\Service;
use App\Models\Ticket;
use App\Models\User;
use App\Models\WhatsappLog;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    // ---------- Layanan ----------
    public function services()
    {
        return view('admin.services', ['services' => Service::orderBy('sort')->get()]);
    }

    public function saveService(Request $request, ?Service $service = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:120'],
            'price' => ['required', 'integer', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:300'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['price_is_from'] = $request->boolean('price_is_from');
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] ??= 0;
        $service ? $service->update($data) : Service::create($data);

        return back()->with('ok', 'Layanan disimpan.');
    }

    // ---------- Kapster ----------
    public function barbers()
    {
        return view('admin.barbers', ['branches' => Branch::with('barbers')->orderBy('sort')->get()]);
    }

    public function saveBarber(Request $request, ?Barber $barber = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'branch_id' => ['required', 'exists:branches,id'],
            'sort' => ['nullable', 'integer'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort'] ??= 0;
        $barber ? $barber->update($data) : Barber::create($data);

        return back()->with('ok', 'Kapster disimpan.');
    }

    // ---------- Cabang ----------
    public function branches()
    {
        return view('admin.branches', ['branches' => Branch::orderBy('sort')->get()]);
    }

    public function saveBranch(Request $request, ?Branch $branch = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'address' => ['required', 'string', 'max:160'],
            'maps_url' => ['nullable', 'url'],
            'phone' => ['nullable', 'string', 'max:20'],
            'weekday_open' => ['required', 'date_format:H:i'],
            'weekday_close' => ['required', 'date_format:H:i'],
            'weekend_open' => ['required', 'date_format:H:i'],
            'weekend_close' => ['required', 'date_format:H:i'],
            'dp_amount' => ['required', 'integer', 'min:0'],
            'slot_minutes' => ['required', 'integer', 'min:10', 'max:180'],
            'late_tolerance_minutes' => ['required', 'integer', 'min:0', 'max:120'],
            'reschedule_min_hours' => ['required', 'integer', 'min:0', 'max:72'],
            'notify_when_ahead' => ['required', 'integer', 'min:0', 'max:20'],
            'booking_days_ahead' => ['required', 'integer', 'min:1', 'max:60'],
            'sort' => ['nullable', 'integer'],
        ]);
        foreach (['queue_enabled', 'booking_enabled', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }
        $data['sort'] ??= 0;
        if ($branch) {
            $branch->update($data);
        } else {
            $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(4));
            Branch::create($data);
        }

        return back()->with('ok', 'Cabang disimpan.');
    }

    // ---------- Pengguna ----------
    public function users()
    {
        return view('admin.users', ['users' => User::with('branch')->orderBy('name')->get(), 'branches' => Branch::orderBy('sort')->get()]);
    }

    public function saveUser(Request $request, ?User $user = null)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', 'in:owner,kasir'],
            'branch_id' => ['nullable', 'required_if:role,kasir', 'exists:branches,id'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($data['role'] === 'owner') {
            $data['branch_id'] = null;
        }
        if ($user && $user->is($request->user()) && $data['role'] !== 'owner') {
            return back()->withErrors(['role' => 'Tidak bisa menurunkan peran akun sendiri.']);
        }
        $user ? $user->update($data) : User::create($data);

        return back()->with('ok', 'Pengguna disimpan.');
    }

    public function deleteUser(Request $request, User $user)
    {
        abort_if($user->is($request->user()), 403);
        $user->delete();

        return back()->with('ok', 'Pengguna dihapus.');
    }

    // ---------- Laporan ----------
    public function report(Request $request)
    {
        $from = $request->date('from') ?? today()->startOfMonth();
        $to = $request->date('to') ?? today();
        $branches = Branch::orderBy('sort')->get();

        $base = Ticket::whereDate('queue_date', '>=', $from->toDateString())->whereDate('queue_date', '<=', $to->toDateString());
        $rows = $branches->map(function ($b) use ($base) {
            $q = (clone $base)->where('branch_id', $b->id);

            return [
                'branch' => $b,
                'done' => (clone $q)->where('status', 'done')->count(),
                'revenue' => (int) (clone $q)->where('status', 'done')->sum('final_price'),
                'dp_forfeit' => (int) (clone $q)->where('status', 'no_show')->sum('amount_paid'),
                'no_show' => (clone $q)->where('status', 'no_show')->count(),
                'skipped' => (clone $q)->whereIn('status', ['skipped', 'cancelled'])->count(),
                'online' => (clone $q)->where('type', 'online')->count(),
                'walkin' => (clone $q)->where('type', 'walkin')->count(),
                'booking' => (clone $q)->where('type', 'booking')->whereNotIn('status', ['expired'])->count(),
            ];
        });
        $perBarber = (clone $base)->where('status', 'done')->whereNotNull('served_by_id')
            ->selectRaw('served_by_id, count(*) as total, sum(final_price) as revenue')
            ->groupBy('served_by_id')->with('servedBy.branch')->get();

        return view('admin.report', compact('from', 'to', 'rows', 'perBarber'));
    }

    public function waLog()
    {
        return view('admin.walog', ['logs' => WhatsappLog::latest()->paginate(50)]);
    }
}
