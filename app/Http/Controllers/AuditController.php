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
        $escapedSearch = addcslashes($search, '%_\\');

        $accessEvents = AccessLog::query()
            ->with('user:id,name,email')
            ->when($search !== '', function ($query) use ($escapedSearch): void {
                $query->where(function ($q) use ($escapedSearch): void {
                    $q->where('event', 'like', "%{$escapedSearch}%")
                        ->orWhere('ip_address', 'like', "%{$escapedSearch}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$escapedSearch}%")->orWhere('email', 'like', "%{$escapedSearch}%"));
                });
            })
            ->latest('occurred_at')
            ->paginate(20, ['*'], 'accesos')
            ->withQueryString();

        $changes = Activity::query()
            ->with('causer')
            ->when($search !== '', function ($query) use ($escapedSearch): void {
                $query->where('description', 'like', "%{$escapedSearch}%")
                    ->orWhere('log_name', 'like', "%{$escapedSearch}%");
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
