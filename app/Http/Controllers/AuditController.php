<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->is_active && $request->user()?->can('audit.view'), 403);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($validated['search'] ?? ''));

        $accessEvents = AccessLog::query()
            ->with('user:id,name,email')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($q) use ($search): void {
                    $q->where('event', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest('occurred_at')
            ->paginate(20, ['*'], 'accesos')
            ->withQueryString();

        $changes = Activity::query()
            ->with('causer')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where('description', 'like', "%{$search}%")
                    ->orWhere('log_name', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(20, ['*'], 'cambios')
            ->withQueryString();

        return view('audit.index', [
            'accessEvents' => $accessEvents,
            'changes' => $changes,
            'search' => $search,
        ]);
    }
}
