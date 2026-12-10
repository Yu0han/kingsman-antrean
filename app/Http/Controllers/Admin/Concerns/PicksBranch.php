<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\Branch;
use App\Models\Ticket;
use Illuminate\Http\Request;

trait PicksBranch
{
    protected function branch(Request $request): Branch
    {
        $allowed = $request->user()->allowedBranches();
        abort_if($allowed->isEmpty(), 403, 'Akun ini belum ditautkan ke cabang.');
        $id = $request->integer('branch') ?: session('admin_branch');
        $branch = $allowed->firstWhere('id', $id) ?? $allowed->first();
        session(['admin_branch' => $branch->id]);

        return $branch;
    }

    protected function authorizeTicket(Request $request, Ticket $ticket): void
    {
        abort_unless($request->user()->allowedBranches()->contains('id', $ticket->branch_id), 403);
    }
}
