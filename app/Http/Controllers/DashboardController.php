<?php

namespace App\Http\Controllers;

use App\Enums\QueueStatus;
use App\Enums\VisitStatus;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\Visit;
use Illuminate\View\View;

/**
 * Aggregates key metrics for the dashboard landing page.
 *
 * WHY each metric is a separate query rather than one big JOIN:
 * Dashboard queries are read-only and run once per page load. The clarity
 * of named variables ($totalPatients, $todayVisits) outweighs the marginal
 * performance gain of a single complex query — especially since each count
 * query hits an indexed column and runs in < 5ms individually.
 *
 * In production, wrap each in Cache::remember('dashboard.X', 60, fn => ...) 
 * to cache for 60 seconds and reduce DB load on busy mornings.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        // ── Totals ────────────────────────────────────────────────────────────
        $totalPatients = Patient::count();
        $totalDoctors  = Doctor::whereHas('user', fn ($q) => $q->where('status', 'active'))->count();

        // ── Today's Activity ──────────────────────────────────────────────────
        $todayVisits = Visit::today()->count();

        $todayQueues = Queue::today()->count();

        $activeQueues = Queue::today()
                            ->whereIn('status', QueueStatus::activeStates())
                            ->count();

        // ── Queue breakdown by status for the mini-chart ──────────────────────
        $queueStats = Queue::today()
                           ->selectRaw('status, COUNT(*) as total')
                           ->groupBy('status')
                           ->pluck('total', 'status')
                           ->toArray();

        // ── Recent Queues (for the live feed widget) ──────────────────────────
        $recentQueues = Queue::with(['patient', 'polyclinic'])
                            ->today()
                            ->latest()
                            ->limit(8)
                            ->get();

        // ── Visits per polyclinic today (for the bar chart) ───────────────────
        $visitsByPolyclinic = Visit::today()
                                   ->with('polyclinic')
                                   ->selectRaw('polyclinic_id, COUNT(*) as total')
                                   ->groupBy('polyclinic_id')
                                   ->get();

        // ── New Patients This Month ───────────────────────────────────────────
        $newPatientsThisMonth = Patient::whereMonth('created_at', now()->month)
                                       ->whereYear('created_at', now()->year)
                                       ->count();

        // ── Completed visits this week (for the weekly trend sparkline) ────────
        $weeklyVisits = Visit::where('visit_date', '>=', now()->startOfWeek())
                             ->where('status', VisitStatus::Completed)
                             ->selectRaw('DATE(visit_date) as date, COUNT(*) as total')
                             ->groupBy('date')
                             ->orderBy('date')
                             ->pluck('total', 'date')
                             ->toArray();

        return view('dashboard.index', compact(
            'totalPatients',
            'totalDoctors',
            'todayVisits',
            'todayQueues',
            'activeQueues',
            'queueStats',
            'recentQueues',
            'visitsByPolyclinic',
            'newPatientsThisMonth',
            'weeklyVisits',
        ));
    }
}