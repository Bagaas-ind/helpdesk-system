<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\Like;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = AuditLog::with('actor:id,name,email')
            ->when($request->filled('action'), fn ($q) => $q->whereRaw("action LIKE ? ESCAPE '!'", [Like::startsWith((string) $request->input('action'))]))
            ->when($request->filled('actor_id'), fn ($q) => $q->where('actor_id', (int) $request->input('actor_id')))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->input('from')))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->input('to')))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.audit.index', [
            'logs' => $logs,
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action'),
            'staff' => User::whereIn('role', ['admin', 'technician'])->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
