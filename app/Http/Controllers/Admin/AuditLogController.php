<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    /** Times are stored in UTC; people read (and filter) this page in Indian time. */
    private const TZ = 'Asia/Kolkata';

    /** Quick groups behind the number tiles. */
    private const GROUPS = [
        'approvals' => ['approved', 'verified', 'finalized'],
        'financial' => ['credited', 'debited', 'settled', 'reimbursed', 'paid', 'marked_paid'],
        'critical'  => ['deleted', 'rejected', 'cancelled', 'receipt_undone'],
    ];

    public function index(Request $request): View|StreamedResponse
    {
        $f = $request->validate([
            'q'       => ['nullable', 'string', 'max:100'],
            'group'   => ['nullable', 'in:'.implode(',', array_keys(self::GROUPS))],
            'module'  => ['nullable', 'string', 'max:255'],
            'action'  => ['nullable', 'string', 'max:255'],
            'user_id' => ['nullable', 'integer'],
            'from'    => ['nullable', 'date'],
            'to'      => ['nullable', 'date'],
        ]);
        $filters = [];
        foreach (['q', 'group', 'module', 'action', 'user_id', 'from', 'to'] as $k) {
            $filters[$k] = trim((string) ($f[$k] ?? ''));
        }

        // everything except the quick group, so the tile numbers stay stable when one is picked
        $base = fn () => AuditLog::query()
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $id = preg_match('/^#?(\d{1,18})$/', $filters['q'], $m) ? (int) $m[1] : null;
                $q->where(fn ($w) => $w
                    ->whereRaw('LOWER(reference_label) LIKE ?', ['%'.mb_strtolower($filters['q']).'%'])
                    ->when($id !== null, fn ($w) => $w->orWhere('reference_id', $id)));
            })
            ->when($filters['module']  ?: null, fn ($q, $v) => $q->where('module', $v))
            ->when($filters['action']  ?: null, fn ($q, $v) => $q->where('action', $v))
            ->when($filters['user_id'] ?: null, fn ($q, $v) => $q->where('user_id', $v))
            ->when($filters['from']    ?: null, fn ($q, $v) => $q->where('created_at', '>=', Carbon::parse($v, self::TZ)->startOfDay()->utc()))
            ->when($filters['to']      ?: null, fn ($q, $v) => $q->where('created_at', '<', Carbon::parse($v, self::TZ)->startOfDay()->addDay()->utc()));
        $filtered = fn () => $base()
            ->when($filters['group'] ?: null, fn ($q, $v) => $q->whereIn('action', self::GROUPS[$v]));

        // CSV export — returns early before building the page
        if ($request->boolean('export')) {
            return $this->streamCsv($filtered);
        }

        $logs = $filtered()
            ->with('user')
            ->latest()->latest('id')
            ->paginate(40)
            ->withQueryString();

        // Group current page by calendar date for the timeline view
        $grouped = $logs->getCollection()
            ->groupBy(fn ($log) => $log->created_at->timezone(self::TZ)->toDateString());

        // Operational insight stats (from filtered set)
        $insights = [
            'today'     => AuditLog::where('created_at', '>=', now(self::TZ)->startOfDay()->utc())->count(),
            'total'     => $base()->count(),
            'approvals' => $base()->whereIn('action', self::GROUPS['approvals'])->count(),
            'financial' => $base()->whereIn('action', self::GROUPS['financial'])->count(),
            'critical'  => $base()->whereIn('action', self::GROUPS['critical'])->count(),
        ];

        $topRow = $base()
            ->select('user_id', DB::raw('count(*) as cnt'))
            ->groupBy('user_id')
            ->orderByDesc('cnt')
            ->first();
        $insights['top_user'] = $topRow ? User::find($topRow->user_id)?->name : null;

        $modules = AuditLog::distinct()->orderBy('module')->pluck('module');
        $actions = AuditLog::distinct()->orderBy('action')->pluck('action');
        $users   = User::orderBy('name')->get();

        return view('admin.audit-logs.index',
            compact('logs', 'grouped', 'filters', 'modules', 'actions', 'users', 'insights'));
    }

    private function streamCsv(callable $filtered): StreamedResponse
    {
        $logs = $filtered()->with('user')->latest()->get();

        return response()->streamDownload(function () use ($logs) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Date', 'Time', 'User', 'Action', 'Module', 'Reference', 'IP Address']);
            foreach ($logs as $log) {
                fputcsv($out, [
                    $log->created_at->timezone(self::TZ)->format('d M Y'),
                    $log->created_at->timezone(self::TZ)->format('h:i A'),
                    $log->user?->name ?? '—',
                    ucfirst($log->action),
                    ucfirst(str_replace('_', ' ', $log->module)),
                    $log->reference_label ?? ($log->reference_id ? "#{$log->reference_id}" : '—'),
                    $log->ip_address ?? '—',
                ]);
            }
            fclose($out);
        }, 'audit-logs-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv']);
    }
}
