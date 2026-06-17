<?php

namespace App\Http\Controllers;

use App\Enums\PrescriptionStatus;
use App\Enums\VisitStatus;
use App\Http\Requests\StoreMedicalRecordRequest;
use App\Models\MedicalRecord;
use App\Models\Prescription;
use App\Models\Visit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * MedicalRecordController — create and show clinical encounter notes.
 *
 * Shallow-nested routes:
 *   GET  /visits/{visit}/records/create  → create()
 *   POST /visits/{visit}/records         → store()
 *   GET  /records/{record}               → show()
 *   GET  /records/{record}/edit          → edit()
 *   PUT  /records/{record}               → update()
 *
 * WHY one big store() transaction for record + diagnoses + prescription:
 * All three are created together or not at all. A partial write
 * (record saved, diagnoses failed) would leave a medically incomplete
 * record that could mislead clinical staff. The transaction gives
 * full atomicity: everything commits or everything rolls back.
 */
class MedicalRecordController extends Controller
{
    public function create(Visit $visit): View
    {
        $this->authorize('create', MedicalRecord::class);

        // Prevent creating a second record for the same visit
        if ($visit->medicalRecord) {
            return redirect()->route('records.show', $visit->medicalRecord)
                             ->with('warning', 'A medical record already exists for this visit.');
        }

        $visit->load(['patient.allergies', 'doctor.user', 'polyclinic']);

        // Previous records for reference (last 3 visits for this patient)
        $previousRecords = MedicalRecord::where('patient_id', $visit->patient_id)
            ->with(['diagnoses', 'visit.doctor.user'])
            ->latest()
            ->limit(3)
            ->get();

        return view('records.create', compact('visit', 'previousRecords'));
    }

    public function store(StoreMedicalRecordRequest $request, Visit $visit): RedirectResponse
    {
        $this->authorize('create', MedicalRecord::class);

        if ($visit->medicalRecord) {
            return redirect()->route('records.show', $visit->medicalRecord)
                             ->with('warning', 'Medical record already exists for this visit.');
        }

        $record = DB::transaction(function () use ($request, $visit) {

            // 1. Create the medical record (SOAP + vitals)
            $record = MedicalRecord::create([
                'visit_id'    => $visit->id,
                'patient_id'  => $visit->patient_id,
                'doctor_id'   => $visit->doctor_id,
                'subjective'  => $request->subjective,
                'objective'   => $request->objective,
                'assessment'  => $request->assessment,
                'plan'        => $request->plan,
                'systolic'    => $request->systolic,
                'diastolic'   => $request->diastolic,
                'temperature' => $request->temperature,
                'weight'      => $request->weight,
                'height'      => $request->height,
            ]);

            // 2. Insert all diagnoses
            $diagnoses = collect($request->diagnoses)
                ->filter(fn ($d) => !empty($d['icd10_code']))
                ->map(fn ($d, $i) => [
                    'medical_record_id'  => $record->id,
                    'icd10_code'         => strtoupper(trim($d['icd10_code'])),
                    'icd10_description'  => trim($d['icd10_description']),
                    'diagnosis_type'     => $d['diagnosis_type'] ?? ($i === 0 ? 'primary' : 'secondary'),
                    'created_at'         => now(),
                    'updated_at'         => now(),
                ])
                ->values()
                ->toArray();

            \App\Models\Diagnosis::insert($diagnoses);

            // 3. Create prescription if requested
            if ($request->boolean('has_prescription') && $request->filled('prescription_items')) {
                $prescriptionNumber = $this->generatePrescriptionNumber();

                $prescription = Prescription::create([
                    'medical_record_id'   => $record->id,
                    'doctor_id'           => $visit->doctor_id,
                    'prescription_number' => $prescriptionNumber,
                    'status'              => PrescriptionStatus::Pending,
                    'notes'               => $request->prescription_notes,
                ]);

                $items = collect($request->prescription_items)
                    ->filter(fn ($item) => !empty($item['medicine_name']))
                    ->map(fn ($item) => [
                        'prescription_id' => $prescription->id,
                        'medicine_name'   => $item['medicine_name'],
                        'dosage'          => $item['dosage'],
                        'frequency'       => $item['frequency'],
                        'quantity'        => (int) $item['quantity'],
                        'instructions'    => $item['instructions'] ?? null,
                        'created_at'      => now(),
                        'updated_at'      => now(),
                    ])
                    ->values()
                    ->toArray();

                \App\Models\PrescriptionItem::insert($items);
            }

            // 4. Mark visit as completed
            $visit->update(['status' => VisitStatus::Completed]);

            return $record;
        });

        return redirect()
            ->route('records.show', $record)
            ->with('success', 'Medical record saved successfully. Visit marked as completed.');
    }

    public function show(MedicalRecord $record): View
    {
        $this->authorize('view', $record);

        $record->load([
            'patient.allergies',
            'doctor.user',
            'visit.queue',
            'diagnoses',
            'prescription.items',
            'prescription.doctor.user',
        ]);

        return view('records.show', compact('record'));
    }

    public function edit(MedicalRecord $record): View
    {
        $this->authorize('update', $record);

        $record->load(['visit.patient', 'diagnoses', 'prescription.items']);

        return view('records.edit', compact('record'));
    }

    public function update(StoreMedicalRecordRequest $request, MedicalRecord $record): RedirectResponse
    {
        $this->authorize('update', $record);

        DB::transaction(function () use ($request, $record) {

            $record->update([
                'subjective'  => $request->subjective,
                'objective'   => $request->objective,
                'assessment'  => $request->assessment,
                'plan'        => $request->plan,
                'systolic'    => $request->systolic,
                'diastolic'   => $request->diastolic,
                'temperature' => $request->temperature,
                'weight'      => $request->weight,
                'height'      => $request->height,
            ]);

            // Replace diagnoses
            $record->diagnoses()->delete();
            $diagnoses = collect($request->diagnoses)
                ->filter(fn ($d) => !empty($d['icd10_code']))
                ->map(fn ($d, $i) => [
                    'medical_record_id' => $record->id,
                    'icd10_code'        => strtoupper(trim($d['icd10_code'])),
                    'icd10_description' => trim($d['icd10_description']),
                    'diagnosis_type'    => $d['diagnosis_type'] ?? ($i === 0 ? 'primary' : 'secondary'),
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ])
                ->values()
                ->toArray();

            \App\Models\Diagnosis::insert($diagnoses);
        });

        return redirect()
            ->route('records.show', $record)
            ->with('success', 'Medical record updated successfully.');
    }

    /**
     * Generate prescription number: RX-{YYYYMMDD}-{seq}
     */
    private function generatePrescriptionNumber(): string
    {
        $date    = today()->format('Ymd');
        $prefix  = "RX-{$date}-";
        $count   = Prescription::whereDate('created_at', today())->count();
        $seq     = str_pad($count + 1, 4, '0', STR_PAD_LEFT);

        return "{$prefix}{$seq}";
    }
}