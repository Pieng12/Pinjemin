<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\ListPageSize;
use App\Services\ActivityService;
use App\Services\AdminDashboardReport;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, ActivityService $activities, AdminDashboardReport $reports): View
    {
        $report = $reports->forPeriod($request->query('period'));

        return view('admin.dashboard', [
            'activity' => $activities->forUser($request->user(), 'admin'),
            'report' => $report,
            'bookingTable' => $this->chartTable($request, $report['buckets'], 'bookings'),
            'transferTable' => $this->chartTable($request, $report['buckets'], 'transfers'),
        ]);
    }

    /** @param list<array{label: string, bookings: int, transferredMinor: int}> $buckets */
    private function chartTable(Request $request, array $buckets, string $name): LengthAwarePaginator
    {
        $pageName = $name.'_page';
        $size = ListPageSize::resolve($request, $name.'_per_page');
        $total = count($buckets);
        $page = min(LengthAwarePaginator::resolveCurrentPage($pageName), max(1, (int) ceil($total / $size)));

        return (new LengthAwarePaginator(
            array_slice($buckets, ($page - 1) * $size, $size),
            $total,
            $size,
            $page,
            ['path' => route('admin.dashboard'), 'pageName' => $pageName],
        ))->withQueryString()->fragment('chart-data-'.$name);
    }
}
