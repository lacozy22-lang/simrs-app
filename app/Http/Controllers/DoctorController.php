<?php

namespace App\Http\Controllers;

use App\Http\Requests\Doctor\StoreDoctorRequest;
use App\Http\Requests\Doctor\UpdateDoctorRequest;
use App\Models\Doctor;
use App\Models\Polyclinic;
use App\Models\Specialization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Doctor Management Controller.
 *
 * Handles CRUD for doctor profiles. Schedule management is handled by
 * the separate DoctorScheduleController to keep both controllers focused.
 *
 * WHY we load users who don't have a doctor profile yet on create:
 * A doctor profile must link to an existing User account (for login).
 * Only showing users without a doctor profile prevents accidentally
 * linking two doctor profiles to the same login account.
 */
class DoctorController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Doctor::class);

        $doctors = Doctor::with(['user', 'specialization', 'polyclinic'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->whereHas('user', fn ($u) =>
                    $u->where('name', 'like', "%{$request->search}%")
                      ->orWhere('email', 'like', "%{$request->search}%")
                )->orWhere('employee_number', 'like', "%{$request->search}%")
                 ->orWhere('str_number', 'like', "%{$request->search}%");
            })
            ->when($request->filled('polyclinic_id'), fn ($q) =>
                $q->where('polyclinic_id', $request->polyclinic_id)
            )
            ->when($request->filled('specialization_id'), fn ($q) =>
                $q->where('specialization_id', $request->specialization_id)
            )
            ->when($request->boolean('with_trashed') && auth()->user()->hasRole('admin'), fn ($q) =>
                $q->withTrashed()
            )
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $polyclinics     = Polyclinic::active()->orderBy('name')->get();
        $specializations = Specialization::orderBy('name')->get();

        return view('doctors.index', compact('doctors', 'polyclinics', 'specializations'));
    }

    public function create(): View
    {
        $this->authorize('create', Doctor::class);

        // Only users who don't already have a doctor profile and have the doctor role
        $availableUsers = User::whereDoesntHave('doctor')
            ->whereHas('roles', fn ($q) => $q->where('name', 'doctor'))
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $polyclinics     = Polyclinic::active()->orderBy('name')->get();
        $specializations = Specialization::orderBy('name')->get();

        return view('doctors.create', compact('availableUsers', 'polyclinics', 'specializations'));
    }

    public function store(StoreDoctorRequest $request): RedirectResponse
    {
        $doctor = Doctor::create($request->validated());

        return redirect()
            ->route('doctors.show', $doctor)
            ->with('success', "Doctor profile created for <strong>{$doctor->name}</strong>.");
    }

    public function show(Doctor $doctor): View
    {
        $this->authorize('view', $doctor);

        $doctor->load([
            'user',
            'specialization',
            'polyclinic',
            'schedules' => fn ($q) => $q->orderBy('day_of_week'),
        ]);

        // Today's queue stats
        $todayStats = [
            'total'     => $doctor->visits()->whereDate('visit_date', today())->count(),
            'completed' => $doctor->visits()->whereDate('visit_date', today())->where('status', 'completed')->count(),
            'remaining' => $doctor->schedules
                ->where('day_of_week', now()->dayOfWeek)
                ->first()
                ?->remainingQuota() ?? 0,
        ];

        $recentVisits = $doctor->visits()
            ->with(['patient'])
            ->whereDate('visit_date', '>=', now()->subDays(30))
            ->latest('visit_date')
            ->limit(8)
            ->get();

        return view('doctors.show', compact('doctor', 'todayStats', 'recentVisits'));
    }

    public function edit(Doctor $doctor): View
    {
        $this->authorize('update', $doctor);

        $doctor->load(['user', 'specialization', 'polyclinic']);

        $polyclinics     = Polyclinic::active()->orderBy('name')->get();
        $specializations = Specialization::orderBy('name')->get();

        return view('doctors.edit', compact('doctor', 'polyclinics', 'specializations'));
    }

    public function update(UpdateDoctorRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->authorize('update', $doctor);

        $doctor->update($request->validated());

        return redirect()
            ->route('doctors.show', $doctor)
            ->with('success', "Doctor profile updated for <strong>{$doctor->name}</strong>.");
    }

    public function destroy(Doctor $doctor): RedirectResponse
    {
        $this->authorize('delete', $doctor);

        $doctor->delete(); // Soft delete

        return redirect()
            ->route('doctors.index')
            ->with('success', "Doctor <strong>{$doctor->name}</strong> has been deactivated.");
    }
}