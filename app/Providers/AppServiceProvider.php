<?php

namespace App\Providers;

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Queue;
use App\Models\User;
use App\Models\Visit;
use App\Observers\PatientObserver;
use App\Policies\DoctorPolicy;
use App\Policies\MedicalRecordPolicy;
use App\Policies\PatientPolicy;
use App\Policies\PrescriptionPolicy;
use App\Policies\QueuePolicy;
use App\Policies\UserPolicy;
use App\Policies\VisitPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Central application bootstrap:
 *   1. Register Eloquent Observers
 *   2. Register Model Policies
 *   3. Register named permission Gates
 *   4. Admin super-bypass via Gate::before()
 *
 * WHY load permissions from DB here instead of config:
 * Permissions are managed at runtime (admin can add/remove them).
 * Hard-coding them in config would require a redeploy for every change.
 * Loading from DB means a seeder or admin action is all that's needed.
 *
 * PERFORMANCE NOTE: On a fresh install with no DB the Permission::all()
 * call would throw. The try/catch ensures the app still boots during
 * `php artisan migrate` before the permissions table exists.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Model → Policy map.
     * Laravel resolves these automatically when $this->authorize() is called.
     */
    protected array $policies = [
        User::class         => UserPolicy::class,
        Patient::class      => PatientPolicy::class,
        Doctor::class       => DoctorPolicy::class,
        Queue::class        => QueuePolicy::class,
        Visit::class        => VisitPolicy::class,
        MedicalRecord::class => MedicalRecordPolicy::class,
        Prescription::class => PrescriptionPolicy::class,
    ];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // ── Observers ─────────────────────────────────────────────────────────
        Patient::observe(PatientObserver::class);

        // ── Policies ──────────────────────────────────────────────────────────
        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // ── Admin super-bypass ────────────────────────────────────────────────
        // Returning true from before() short-circuits ALL gate/policy checks
        // for this user. Returning null falls through to the normal check.
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('admin')) {
                return true;
            }
        });

        // ── Named permission gates ────────────────────────────────────────────
        // Each permission name (e.g. 'patients.create') becomes a Gate.
        // Used in routes:  ->middleware('permission:patients.create')
        // Used in Blade:   @can('patients.create')
        // Used in PHP:     Gate::allows('patients.create')
        try {
            $permissions = \App\Models\Permission::all();
            foreach ($permissions as $permission) {
                Gate::define($permission->name, function ($user) use ($permission) {
                    return $user->hasPermission($permission->name);
                });
            }
        } catch (\Exception $e) {
            // DB not yet migrated — safe to skip during artisan migrate
        }
    }
}
