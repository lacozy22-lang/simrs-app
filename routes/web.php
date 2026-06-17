<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\DoctorScheduleController;
use App\Http\Controllers\QueueController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\MedicalRecordController;
use App\Http\Controllers\PrescriptionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReportController;

/*
|--------------------------------------------------------------------------
| Route Organization Strategy
|--------------------------------------------------------------------------
|
| WHY grouped routes with shared middleware:
| Every authenticated route needs both 'auth' (is the user logged in?) and
| 'active.user' (is their account still active?). Grouping them avoids
| repeating ->middleware([...]) on every individual route.
|
| WHY resource routes:
| Laravel's resource() method generates the 7 standard RESTful routes
| (index, create, store, show, edit, update, destroy) in one line and
| follows a naming convention that the whole team can predict. We use
| 'except' to skip routes we don't need, keeping the route list clean.
|
| Naming convention: {resource}.{action}
|   patients.index, patients.show, patients.create, patients.store,
|   patients.edit, patients.update, patients.destroy
|
*/

// ── Public routes ────────────────────────────────────────────────────────────

Route::middleware('guest')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
     ->middleware('auth')
     ->name('logout');

// ── Authenticated routes ─────────────────────────────────────────────────────

Route::middleware(['auth', 'active.user'])->group(function () {

    // Dashboard
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // ── Patient Management ────────────────────────────────────────────────────
    Route::resource('patients', PatientController::class);

    Route::prefix('patients/{patient}')->name('patients.')->group(function () {
        Route::get('history',         [PatientController::class, 'history'])->name('history');
        Route::delete('allergies/{allergy}', [PatientController::class, 'destroyAllergy'])->name('allergies.destroy');
    });

    // ── Doctor Management ─────────────────────────────────────────────────────
    Route::resource('doctors', DoctorController::class);

    Route::prefix('doctors/{doctor}/schedules')->name('doctors.schedules.')->group(function () {
        Route::get('/',           [DoctorScheduleController::class, 'index'])->name('index');
        Route::post('/',          [DoctorScheduleController::class, 'store'])->name('store');
        Route::put('/{schedule}', [DoctorScheduleController::class, 'update'])->name('update');
        Route::delete('/{schedule}', [DoctorScheduleController::class, 'destroy'])->name('destroy');
    });

    // ── Queue Management ──────────────────────────────────────────────────────
    Route::resource('queues', QueueController::class)->except(['edit', 'update']);

    Route::prefix('queues/{queue}')->name('queues.')->group(function () {
        Route::patch('call',   [QueueController::class, 'call'])->name('call');
        Route::patch('serve',  [QueueController::class, 'serve'])->name('serve');
        Route::patch('done',   [QueueController::class, 'done'])->name('done');
        Route::patch('skip',   [QueueController::class, 'skip'])->name('skip');
        Route::patch('cancel', [QueueController::class, 'cancel'])->name('cancel');
    });

    // Public queue monitor (no auth needed for a TV display — could be moved to guest)
    Route::get('queue-monitor', [QueueController::class, 'monitor'])->name('queues.monitor');

    // ── Visits ────────────────────────────────────────────────────────────────
    Route::resource('visits', VisitController::class)->only(['show', 'store']);

    // ── Medical Records ───────────────────────────────────────────────────────
    Route::resource('visits.records', MedicalRecordController::class)
         ->shallow()        // shallow nesting: nested for create/store, flat for show/edit/update
         ->except(['index', 'destroy']);

    // ── Prescriptions ─────────────────────────────────────────────────────────
    Route::resource('records.prescriptions', PrescriptionController::class)
         ->shallow()
         ->except(['index', 'destroy']);

    Route::patch('prescriptions/{prescription}/dispense',
        [PrescriptionController::class, 'dispense'])->name('prescriptions.dispense');

    // ── User & Role Management (admin only) ───────────────────────────────────
    Route::middleware('permission:users.view')->group(function () {
        Route::resource('users', UserController::class);
        Route::get('roles', [\App\Http\Controllers\RoleController::class, 'index'])->name('roles.index');
        Route::post('roles/{role}/permissions', [\App\Http\Controllers\RoleController::class, 'syncPermissions'])->name('roles.permissions.sync');
    });

    // ── Reports ───────────────────────────────────────────────────────────────
    Route::middleware('permission:reports.view')->prefix('reports')->name('reports.')->group(function () {
        Route::get('daily',    [ReportController::class, 'daily'])->name('daily');
        Route::get('patients', [ReportController::class, 'patients'])->name('patients');
        Route::get('doctors',  [ReportController::class, 'doctors'])->name('doctors');
        Route::get('diagnoses',[ReportController::class, 'diagnoses'])->name('diagnoses');
    });
});