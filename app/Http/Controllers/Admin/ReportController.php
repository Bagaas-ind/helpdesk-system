<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use App\Services\AuditLogger;
use App\Services\ReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): View
    {
        [$from, $to] = $this->range($request);

        return view('admin.reports.index', ['r' => $reports->summary($from, $to, (int) $request->user()->tenant_id), 'from' => $from, 'to' => $to]);
    }

    public function export(Request $request, AuditLogger $audit): StreamedResponse
    {
        [$from, $to] = $this->range($request);
        $tenantId = (int) $request->user()->tenant_id;
        abort_unless($tenantId > 0, 403);
        $audit->log('report.exported', $request->user(), null, ['from' => $from->toDateString(), 'to' => $to->toDateString()]);

        return response()->streamDownload(function () use ($from, $to, $tenantId) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Subject', 'Category', 'Priority', 'Status', 'Reporter', 'Technician', 'Created', 'Resolved', 'Closed', 'Reopen count']);
            Ticket::with(['reporter:id,name', 'technician:id,name', 'category:id,name'])
                ->where('tenant_id', $tenantId)
                ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->orderBy('id')
                ->chunk(500, function ($tickets) use ($out) {
                    foreach ($tickets as $t) {
                        fputcsv($out, array_map([ReportService::class, 'csvSafe'], [
                            $t->reference, $t->subject, $t->category?->name, $t->priority->value, $t->status->value,
                            $t->reporter?->name, $t->technician?->name, $t->created_at, $t->resolved_at, $t->closed_at, $t->reopen_count,
                        ]));
                    }
                });
            fclose($out);
        }, 'helpdesk-report-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function range(Request $request): array
    {
        $parse = function (?string $v, Carbon $default) {
            try {
                return $v ? Carbon::parse($v) : $default;
            } catch (\Throwable) {
                return $default;
            }
        };
        $to = $parse($request->query('to'), now());
        $from = $parse($request->query('from'), now()->subDays(29));
        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }
}
