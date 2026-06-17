<?php

namespace App\Http\Controllers;

use App\Http\Requests\Doctor\StoreDoctorScheduleRequest;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Manages a doctor's weekly recurring schedule slots.
 *
 * WHY this is a separate controller from DoctorController:
 * DoctorController handles the doctor profile (who they are, their
 * credentials, their polyclinic). Schedule management is a distinct
 * operational concern — who works when, with what quota.
 * Separating them keeps both controllers under ~80 lines.
 *
 * Route: /doctors/{doctor}/schedules
 * Named: doctors.schedules.*
 */
class DoctorScheduleController extends Controller
{
    private array $dayNames = [
        0 => 'Sunday', 1 => 'Monday', 2 => 'Tuesday',
        3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday',
    ];

    public function index(Doctor $doctor): View
    {
        $this->authorize('view', $doctor);

        $doctor->load([
            'schedules'     => fn ($q) => $q->orderBy('day_of_week'),
            'specialization',
            'polyclinic',
            'user',
        ]);

        // Build a map of day → schedule for the week grid view
        $scheduleByDay = $doctor->schedules->keyBy('day_of_week');

        // How many days does each schedule have a remaining quota today?
        $todaySchedule = $doctor->schedules
            ->where('day_of_week', now()->dayOfWeek)
            ->where('is_active', true)
            ->first();

        return view('doctors.schedules', compact('doctor', 'scheduleByDay', 'todaySchedule'));
    }

    public function store(StoreDoctorScheduleRequest $request, Doctor $doctor): RedirectResponse
    {
        $this->authorize('manageSchedule', $doctor);

        $doctor->schedules()->create($request->validated());

        $dayName = $this->dayNames[$request->day_of_week];

        return redirect()
            ->route('doctors.schedules.index', $doctor)
            ->with('success', "Schedule added for <strong>{$dayName}</strong>.");
    }

    public function update(Request $request, Doctor $doctor, DoctorSchedule $schedule): RedirectResponse
    {
        $this->authorize('manageSchedule', $doctor);

        abort_if($schedule->doctor_id !== $doctor->id, 403, 'Schedule does not belong to this doctor.');

        $validated = $request->validate([
            'start_time' => ['required', 'date_format:H:i'],
            'end_time'   => ['required', 'date_format:H:i', 'after:start_time'],
            'quota'      => ['required', 'integer', 'min:1', 'max:200'],
            'is_active'  => ['boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $schedule->update($validated);

        return redirect()
            ->route('doctors.schedules.index', $doctor)
            ->with('success', 'Schedule updated successfully.');
    }

    public function destroy(Doctor $doctor, DoctorSchedule $schedule): RedirectResponse
    {
        $this->authorize('manageSchedule', $doctor);

        abort_if($schedule->doctor_id !== $doctor->id, 403);

        // Prevent deletion if this schedule has future queues
        $hasUpcomingQueues = $schedule->queues()
            ->whereDate('queue_date', '>=', today())
            ->whereIn('status', ['waiting', 'called', 'serving'])
            ->exists();

        if ($hasUpcomingQueues) {
            return back()->with('error', 'Cannot delete this schedule — it has active queues. Please cancel the queues first.');
        }

        $dayName = $this->dayNames[$schedule->day_of_week];
        $schedule->delete();

        return redirect()
            ->route('doctors.schedules.index', $doctor)
            ->with('success', "Schedule for <strong>{$dayName}</strong> removed.");
    }
}