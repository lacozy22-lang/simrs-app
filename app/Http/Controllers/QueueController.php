<?php

namespace App\Http\Controllers;

use App\Http\Requests\Queue\StoreQueueRequest;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Polyclinic;
use App\Models\Queue;
use App\Services\QueueService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Queue Management Controller.
 *
 * WHY the controller is thin and delegates to QueueService:
 * The controller's only job is:
 *   1. Authorize the request
 *   2. Validate input (via FormRequest)
 *   3. Call QueueService
 *   4. Return the response
 *
 * All business rules (quota check, duplicate check, state machine,
 * Visit creation) live in QueueService where they can be unit tested
 * independently of the HTTP layer.
 *
 * Route methods:
 *   index, create, store, show, destroy (standard resource minus edit/update)
 *   call, serve, done, skip, cancel (custom state transition actions)
 *   monitor (public queue display screen)
 */
class QueueController extends Controller
{
    public function __construct(private QueueService $queueService)
    {
    }

    // ── Index ─────────────────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Queue::class);

        $queues = Queue::with(['patient', 'polyclinic', 'doctorSchedule.doctor.user'])
            ->when($request->filled('date'), fn ($q) =>
                $q->whereDate('queue_date', $request->date)
            , fn ($q) =>
                $q->whereDate('queue_date', today())
            )
            ->when($request->filled('polyclinic_id'), fn ($q) =>
                $q->where('polyclinic_id', $request->polyclinic_id)
            )
            ->when($request->filled('status'), fn ($q) =>
                $q->where('status', $request->status)
            )
            ->orderByRaw("FIELD(status, 'calling', 'serving', 'waiting', 'done', 'skipped', 'cancelled')")
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        $polyclinics = Polyclinic::active()->orderBy('name')->get();

        // Summary counts for the top stat bar
        $summary = Queue::whereDate('queue_date', $request->date ?? today())
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('queues.index', compact('queues', 'polyclinics', 'summary'));
    }

    // ── Create / Store ────────────────────────────────────────────────────────

    public function create(Request $request): View
    {
        $this->authorize('create', Queue::class);

        // Pre-select patient if passed from patients.show
        $patient = $request->filled('patient_id')
            ? Patient::findOrFail($request->patient_id)
            : null;

        // Only show schedules for today that are active and have remaining quota
        $todaySchedules = DoctorSchedule::with(['doctor.user', 'doctor.polyclinic'])
            ->where('day_of_week', now()->dayOfWeek)
            ->where('is_active', true)
            ->get()
            ->filter(fn ($s) => $s->remainingQuota() > 0)
            ->values();

        return view('queues.create', compact('patient', 'todaySchedules'));
    }

    public function store(StoreQueueRequest $request): RedirectResponse
    {
        $patient  = Patient::findOrFail($request->patient_id);
        $schedule = DoctorSchedule::with('doctor.polyclinic')->findOrFail($request->doctor_schedule_id);

        try {
            $queue = $this->queueService->generateQueue($patient, $schedule);
        } catch (\DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('queues.show', $queue)
            ->with('success', "Queue registered: <strong>{$queue->queue_number}</strong> for {$patient->name}.");
    }

    // ── Show ──────────────────────────────────────────────────────────────────

    public function show(Queue $queue): View
    {
        $this->authorize('view', $queue);

        $queue->load([
            'patient.allergies',
            'polyclinic',
            'doctorSchedule.doctor.user',
            'visit.medicalRecord.diagnoses',
            'visit.medicalRecord.prescription.items',
        ]);

        return view('queues.show', compact('queue'));
    }

    // ── Destroy ───────────────────────────────────────────────────────────────

    public function destroy(Queue $queue): RedirectResponse
    {
        $this->authorize('cancel', $queue);

        try {
            $this->queueService->cancelQueue($queue);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('queues.index')
            ->with('success', "Queue {$queue->queue_number} cancelled.");
    }

    // ── State Transition Actions ──────────────────────────────────────────────

    public function call(Queue $queue): RedirectResponse
    {
        $this->authorize('manage', $queue);

        try {
            $this->queueService->callQueue($queue);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Calling queue <strong>{$queue->queue_number}</strong>.");
    }

    public function serve(Queue $queue): RedirectResponse
    {
        $this->authorize('manage', $queue);

        try {
            $visit = $this->queueService->serveQueue($queue);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('visits.show', $visit)
            ->with('success', "Visit opened for <strong>{$queue->patient->name}</strong>. Please record the examination.");
    }

    public function done(Queue $queue): RedirectResponse
    {
        $this->authorize('manage', $queue);

        try {
            $this->queueService->completeQueue($queue);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Queue {$queue->queue_number} marked as done.");
    }

    public function skip(Queue $queue): RedirectResponse
    {
        $this->authorize('manage', $queue);

        try {
            $this->queueService->skipQueue($queue);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Queue {$queue->queue_number} skipped.");
    }

    public function cancel(Queue $queue): RedirectResponse
    {
        $this->authorize('cancel', $queue);

        try {
            $this->queueService->cancelQueue($queue);
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Queue {$queue->queue_number} cancelled.");
    }

    // ── Queue Monitor (public kiosk/TV display) ───────────────────────────────

    /**
     * Public queue monitor screen — auto-refreshes every 15 seconds.
     * Shows all active queues for today grouped by polyclinic.
     * No auth required: this runs on a TV or kiosk in the waiting area.
     */
    public function monitor(Request $request): View
    {
        $polyclinics = Polyclinic::active()->orderBy('name')->get();

        $selectedPolyclinic = $request->filled('polyclinic_id')
            ? Polyclinic::find($request->polyclinic_id)
            : $polyclinics->first();

        $queues = Queue::with(['patient'])
            ->whereDate('queue_date', today())
            ->when($selectedPolyclinic, fn ($q) =>
                $q->where('polyclinic_id', $selectedPolyclinic->id)
            )
            ->whereIn('status', ['waiting', 'called', 'serving'])
            ->orderByRaw("FIELD(status, 'serving', 'called', 'waiting')")
            ->orderBy('created_at')
            ->get();

        $nowServing = $queues->where('status', 'serving')->first()
                  ?? $queues->where('status', 'called')->first();

        $waitingCount = $queues->where('status', 'waiting')->count();

        return view('queues.monitor', compact(
            'queues', 'polyclinics', 'selectedPolyclinic',
            'nowServing', 'waitingCount'
        ));
    }
}