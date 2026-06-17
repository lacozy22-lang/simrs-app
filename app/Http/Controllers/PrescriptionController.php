<?php

namespace App\Http\Controllers;

use App\Enums\PrescriptionStatus;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * PrescriptionController handles dispensing prescriptions.
 *
 * Writing a prescription is done inside MedicalRecordController::store()
 * as part of the atomic record creation. This controller handles the
 * downstream pharmacy workflow: marking a prescription as dispensed.
 *
 * Routes (shallow nested under records):
 *   GET  /records/{record}/prescriptions/create  → create()
 *   POST /records/{record}/prescriptions         → store()  (future: standalone prescription)
 *   GET  /prescriptions/{prescription}           → show()
 *   PATCH /prescriptions/{prescription}/dispense → dispense()
 */
class PrescriptionController extends Controller
{
    public function show(Prescription $prescription): View
    {
        $this->authorize('view', $prescription);

        $prescription->load([
            'items',
            'doctor.user',
            'medicalRecord.patient',
            'medicalRecord.diagnoses',
        ]);

        return view('prescriptions.show', compact('prescription'));
    }

    /**
     * Mark prescription as dispensed (pharmacy/cashier action).
     */
    public function dispense(Prescription $prescription): RedirectResponse
    {
        $this->authorize('dispense', $prescription);

        $prescription->update(['status' => PrescriptionStatus::Dispensed]);

        return back()->with('success', "Prescription <strong>{$prescription->prescription_number}</strong> marked as dispensed.");
    }

    /**
     * Stub for create — prescriptions are created inline with medical records.
     * Kept to satisfy the resourceful route binding.
     */
    public function create(MedicalRecord $record): RedirectResponse
    {
        return redirect()
            ->route('records.show', $record)
            ->with('info', 'Prescriptions are written as part of the medical record.');
    }

    public function store(): RedirectResponse
    {
        return redirect()->route('queues.index');
    }
}