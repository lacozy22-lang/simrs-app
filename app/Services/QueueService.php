<?php

namespace App\Services;

use App\Enums\QueueStatus;
use App\Enums\VisitStatus;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Queue;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

/**
 * QueueService — all queue business logic lives here.
 *
 * WHY a Service instead of putting this in the Controller:
 * Queue generation involves:
 *   1. Checking quota availability
 *   2. Generating a unique queue number
 *   3. Inserting the queue row (with a DB lock to prevent duplicates)
 *   4. Creating a Visit when serving starts
 *
 * This is too much for a controller method. The Service is independently
 * testable and reusable — e.g. a future API endpoint or artisan command
 * can also call generateQueue() without duplicating logic.
 */
class QueueService
{
    /**
     * Generate a new queue ticket for a patient.
     *
     * Uses a DB transaction + lockForUpdate to prevent two simultaneous
     * registrations from getting the same queue number.
     *
     * @throws \DomainException  if the schedule is full or inactive
     * @throws \RuntimeException if the patient already has an active queue today
     */
    public function generateQueue(Patient $patient, DoctorSchedule $schedule): Queue
    {
        return DB::transaction(function () use ($patient, $schedule) {

            // Load fresh with lock to prevent concurrent duplicate checks
            $schedule = DoctorSchedule::lockForUpdate()->find($schedule->id);

            // Guard: schedule must be active
            if (! $schedule->is_active) {
                throw new \DomainException("This doctor's schedule is currently inactive.");
            }

            // Guard: quota must not be exceeded
            if ($schedule->remainingQuota() <= 0) {
                throw new \DomainException("Sorry, today's quota for this schedule is full.");
            }

            // Guard: patient must not already have an active queue today
            $existingQueue = $patient->queues()
                ->whereDate('queue_date', today())
                ->where('doctor_schedule_id', $schedule->id)
                ->whereIn('status', QueueStatus::activeStates())
                ->lockForUpdate()
                ->first();

            if ($existingQueue) {
                throw new \RuntimeException(
                    "Patient already has an active queue today: {$existingQueue->queue_number}"
                );
            }

            // Generate the queue number: {POLYCLINIC_CODE}-{YYYYMMDD}-{SEQ}
            $queueNumber = $this->generateQueueNumber($schedule->doctor->polyclinic->code);

            return Queue::create([
                'patient_id'          => $patient->id,
                'doctor_schedule_id'  => $schedule->id,
                'polyclinic_id'       => $schedule->doctor->polyclinic_id,
                'queue_number'        => $queueNumber,
                'queue_date'          => today(),
                'status'              => QueueStatus::Waiting,
            ]);
        });
    }

    /**
     * Advance a queue entry to Called status and return it.
     * Called by the nurse/doctor via the queue management screen.
     */
    public function callQueue(Queue $queue): Queue
    {
        $queue->transitionTo(QueueStatus::Called);
        return $queue->fresh();
    }

    /**
     * Advance to Serving and create a Visit record.
     *
     * WHY create the Visit here instead of in the controller:
     * The Visit is a side-effect of the queue state transition.
     * Keeping both operations in the same transaction means they
     * either both succeed or both fail — no dangling queue in "serving"
     * state without a corresponding Visit.
     */
    public function serveQueue(Queue $queue): Visit
    {
        return DB::transaction(function () use ($queue) {
            $queue->transitionTo(QueueStatus::Serving);

            // Create the Visit — the central encounter record
            $visit = Visit::create([
                'queue_id'      => $queue->id,
                'patient_id'    => $queue->patient_id,
                'doctor_id'     => $queue->doctorSchedule->doctor_id,
                'polyclinic_id' => $queue->polyclinic_id,
                'visit_date'    => today(),
                'status'        => VisitStatus::InProgress,
            ]);

            return $visit;
        });
    }

    /**
     * Mark queue as Done and complete the Visit.
     */
    public function completeQueue(Queue $queue): void
    {
        DB::transaction(function () use ($queue) {
            $queue->transitionTo(QueueStatus::Done);

            if ($queue->visit) {
                $queue->visit->update(['status' => VisitStatus::Completed]);
            }
        });
    }

    /**
     * Skip a queue entry (patient didn't respond when called).
     */
    public function skipQueue(Queue $queue): void
    {
        $queue->transitionTo(QueueStatus::Skipped);
    }

    /**
     * Cancel a queue entry.
     */
    public function cancelQueue(Queue $queue): void
    {
        DB::transaction(function () use ($queue) {
            $queue->transitionTo(QueueStatus::Cancelled);

            // If a visit was already opened, cancel it too
            if ($queue->visit && $queue->visit->status === VisitStatus::InProgress) {
                $queue->visit->update(['status' => VisitStatus::Cancelled]);
            }
        });
    }

    /**
     * Generate a sequential, zero-padded queue number for today.
     *
     * Format: {CODE}-{YYYYMMDD}-{SEQ}
     * Example: UMM-20241201-001
     *
     * The sequence resets to 001 each calendar day per polyclinic code.
     * lockForUpdate in generateQueue() ensures no two concurrent requests
     * get the same sequence number.
     */
    private function generateQueueNumber(string $polyclinicCode): string
    {
        $dateStr = today()->format('Ymd');
        $prefix  = "{$polyclinicCode}-{$dateStr}-";

        $lastCount = Queue::whereDate('queue_date', today())
            ->where('queue_number', 'like', "{$prefix}%")
            ->count();

        $sequence = str_pad($lastCount + 1, 3, '0', STR_PAD_LEFT);

        return "{$prefix}{$sequence}";
    }
}