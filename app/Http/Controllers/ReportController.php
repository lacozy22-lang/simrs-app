<?php

namespace App\Http\Controllers;

use App\Models\Diagnosis;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Visit;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * ReportController — read-only analytical views for management.
 *
 * WHY all queries are scoped by date range from the request:
 * Reports are always for a specific period. Without scoping, a clinic
 * with 5 years of data would query every row — unacceptably slow.
 * The default is always the current month to match the most common
 * management reporting need (monthly performance review).
 *
 * WHY raw selectRaw instead of Eloquent accessors for aggregates:
 * Aggregate queries (COUNT, SUM, GROUP BY) are far more efficient in
 * raw SQL than loading full Eloquent models and computing in PHP.
 * We only use Eloquent for the result hydration, not the aggregation.
 */
class ReportController extends Controller
{
    // ── Daily Report ──────────────────────────────────────────────────────────

    public function daily(Request $request): View
    {
        $this->authorize('reports.view', \App\Models\User::class);

        $date = $request->filled('date')
            ? \Carbon\Carbon::parse($request->date)
            : today();

        // Visits by polyclinic for the selected date
        $visitsByPolyclinic = Visit::whereDate('visit_date', $date)
            ->with('polyclinic')
            ->selectRaw('polyclinic_id, status, COUNT(*) as total')
            ->groupBy('polyclinic_id', 'status')
            ->get()
            ->groupBy('polyclinic_id');

        // Hourly visit distribution (for the bar chart)
        $hourlyVisits = Visit::whereDate('visit_date', $date)
            ->selectRaw('HOUR(created_at) as hour, COUNT(*) as total')
            ->groupBy('hour')
            ->orderBy('hour')
            ->pluck('total', 'hour')
            ->toArray();

        // Top diagnoses of the day
        $topDiagnoses = Diagnosis::whereHas('medicalRecord.visit', fn ($q) =>
                $q->whereDate('visit_date', $date)
            )
            ->selectRaw('icd10_code, icd10_description, COUNT(*) as total')
            ->groupBy('icd10_code', 'icd10_description')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $polyclinics  = Polyclinic::active()->orderBy('name')->get();

        return view('reports.daily', compact(
            'date', 'visitsByPolyclinic', 'hourlyVisits', 'topDiagnoses', 'polyclinics'
        ));
    }

    // ── Patient Report ────────────────────────────────────────────────────────

    public function patients(Request $request): View
    {
        $this->authorize('reports.view', \App\Models\User::class);

        [$from, $to] = $this->dateRange($request);

        // New registrations per day in the period
        $registrationsPerDay = Patient::whereBetween('created_at', [$from->startOfDay(), $to->endOfDay()])
            ->selectRaw('DATE(created_at) as date, COUNT(*) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date')
            ->toArray();

        // Patient type breakdown
        $byType = Patient::selectRaw('patient_type, COUNT(*) as total')
            ->groupBy('patient_type')
            ->pluck('total', 'patient_type')
            ->toArray();

        // Gender breakdown
        $byGender = Patient::selectRaw('gender, COUNT(*) as total')
            ->groupBy('gender')
            ->pluck('total', 'gender')
            ->toArray();

        // Age distribution (buckets)
        $ageDistribution = Patient::selectRaw("
            CASE
                WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 5  THEN '0–4'
                WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 15 THEN '5–14'
                WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 25 THEN '15–24'
                WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 45 THEN '25–44'
                WHEN TIMESTAMPDIFF(YEAR, date_of_birth, CURDATE()) < 65 THEN '45–64'
                ELSE '65+'
            END as age_group,
            COUNT(*) as total
        ")
        ->groupBy('age_group')
        ->orderBy('age_group')
        ->pluck('total', 'age_group')
        ->toArray();

        $totalPatients     = Patient::count();
        $newThisPeriod     = array_sum($registrationsPerDay);

        return view('reports.patients', compact(
            'from', 'to', 'registrationsPerDay', 'byType',
            'byGender', 'ageDistribution', 'totalPatients', 'newThisPeriod'
        ));
    }

    // ── Doctor / Visit Report ─────────────────────────────────────────────────

    public function doctors(Request $request): View
    {
        $this->authorize('reports.view', \App\Models\User::class);

        [$from, $to] = $this->dateRange($request);

        // Visits per doctor in the period
        $doctorStats = Visit::whereBetween('visit_date', [$from, $to])
            ->with(['doctor.user', 'doctor.specialization', 'doctor.polyclinic'])
            ->selectRaw('doctor_id, COUNT(*) as total_visits,
                         SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) as completed,
                         SUM(CASE WHEN status = "cancelled" THEN 1 ELSE 0 END) as cancelled')
            ->groupBy('doctor_id')
            ->orderByDesc('total_visits')
            ->get();

        // Daily visits trend across all doctors
        $dailyVisits = Visit::whereBetween('visit_date', [$from, $to])
            ->selectRaw('DATE(visit_date) as date, COUNT(*) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->pluck('total', 'date')
            ->toArray();

        return view('reports.doctors', compact('from', 'to', 'doctorStats', 'dailyVisits'));
    }

    // ── Diagnosis Report ──────────────────────────────────────────────────────

    public function diagnoses(Request $request): View
    {
        $this->authorize('reports.view', \App\Models\User::class);

        [$from, $to] = $this->dateRange($request);

        // Top diagnoses by frequency
        $topDiagnoses = Diagnosis::whereHas('medicalRecord.visit', fn ($q) =>
                $q->whereBetween('visit_date', [$from, $to])
            )
            ->selectRaw('icd10_code, icd10_description, COUNT(*) as total')
            ->groupBy('icd10_code', 'icd10_description')
            ->orderByDesc('total')
            ->limit(20)
            ->get();

        // Primary diagnoses only
        $primaryDiagnoses = Diagnosis::where('diagnosis_type', 'primary')
            ->whereHas('medicalRecord.visit', fn ($q) =>
                $q->whereBetween('visit_date', [$from, $to])
            )
            ->selectRaw('icd10_code, icd10_description, COUNT(*) as total')
            ->groupBy('icd10_code', 'icd10_description')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $totalDiagnoses = $topDiagnoses->sum('total');

        return view('reports.diagnoses', compact(
            'from', 'to', 'topDiagnoses', 'primaryDiagnoses', 'totalDiagnoses'
        ));
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Parse from/to date range from request, defaulting to current month.
     *
     * @return array{0: \Carbon\Carbon, 1: \Carbon\Carbon}
     */
    private function dateRange(Request $request): array
    {
        $from = $request->filled('from')
            ? \Carbon\Carbon::parse($request->from)->startOfDay()
            : now()->startOfMonth();

        $to = $request->filled('to')
            ? \Carbon\Carbon::parse($request->to)->endOfDay()
            : now()->endOfMonth();

        // Clamp: never allow to < from
        if ($to->lt($from)) {
            $to = $from->copy()->endOfDay();
        }

        // Clamp: never allow range > 366 days to prevent runaway queries
        if ($from->diffInDays($to) > 366) {
            $to = $from->copy()->addDays(366);
        }

        return [$from, $to];
    }
}