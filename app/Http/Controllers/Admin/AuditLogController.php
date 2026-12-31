<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', AuditLog::class);

        return view('admin.audit-logs.index', [
            'logs' => AuditLog::query()
                ->with('user:id,name,email')
                ->orderByDesc('created_at')
                ->paginate(30),
        ]);
    }
}
