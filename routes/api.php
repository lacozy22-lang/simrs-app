<?php

use App\Http\Controllers\Api\PatientSearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
| Lightweight JSON endpoints used by frontend JavaScript (AJAX).
| All routes require authentication via the 'auth' middleware.
|
| WHY not a full REST API with tokens/Sanctum:
| This system uses session-based auth (web guard). The API routes here
| are same-session AJAX calls — not for external consumers. Using the
| 'web' middleware group (with CSRF) keeps security consistent with
| the rest of the app without adding Sanctum complexity.
*/

Route::middleware(['web', 'auth', 'active.user'])->group(function () {

    // Patient live search for queue registration form
    // GET /api/patients/search?q={term}
    Route::get('patients/search', PatientSearchController::class)
         ->name('api.patients.search');

});
