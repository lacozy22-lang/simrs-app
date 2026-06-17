<?php

namespace App\Http\Controllers;

use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * VisitController handles displaying the visit encounter page.
 *
 * WHY visits are created by QueueService::serveQueue(), not here:
 * A visit is a side-effect of advancing a queue to "serving" state.
 * Creating it inside the QueueService ensures the queue transition
 * and visit creation are always atomic (same DB transaction).
 *
 * This controller's job is read-only display. The doctor writes the
 * medical record via MedicalRecordController, nested under visits.
 */
class VisitController extends Controller
{
    public function show(Visit $visit): View
    {
        $this->authorize('view', $visit);

        $visit->load([
            'patient.allergies',
            'doctor.user',
            'doctor.specialization',
            'polyclinic',
            'queue',
            'medicalRecord.diagnoses',
            'medicalRecord.prescription.items',
        ]);

        // Last 3 visits for the patient (excluding current) for doctor reference
        $previousVisits = Visit::where('patient_id', $visit->patient_id)
            ->where('id', '!=', $visit->id)
            ->with(['medicalRecord.diagnoses', 'doctor.user'])
            ->latest('visit_date')
            ->limit(3)
            ->get();

        return view('visits.show', compact('visit', 'previousVisits'));
    }

    /**
     * Store is called by QueueService — keeping this stub so the route
     * resolves. Actual creation is in QueueService::serveQueue().
     */
    public function store(Request $request): RedirectResponse
    {
        return redirect()->route('queues.index');
    }
}