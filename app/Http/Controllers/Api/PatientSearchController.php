<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Lightweight patient search endpoint for the queue create form's
 * live-search input. Returns minimal data — just enough to populate
 * the selection UI and pass the patient_id to the form.
 *
 * WHY a separate API controller rather than returning JSON from PatientController:
 * PatientController returns Views. Mixing JSON responses into it blurs its
 * responsibility. A dedicated Api\ controller makes the intent clear and
 * allows different middleware (e.g. throttle) if needed.
 *
 * Route: GET /api/patients/search?q={term}
 */
class PatientSearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $patients = Patient::search($request->q)
            ->with('allergies')
            ->limit(8)
            ->get()
            ->map(fn ($p) => [
                'id'                     => $p->id,
                'name'                   => $p->name,
                'medical_record_number'  => $p->medical_record_number,
                'nik_masked'             => substr($p->nik, 0, 6) . '****' . substr($p->nik, -4),
                'age'                    => $p->age,
                'gender'                 => $p->gender->label(),
                'patient_type'           => $p->patient_type->label(),
                'allergies'              => $p->allergies->map(fn ($a) => [
                    'allergen' => $a->allergen,
                    'severity' => $a->severity->label(),
                ]),
            ]);

        return response()->json(['data' => $patients]);
    }
}