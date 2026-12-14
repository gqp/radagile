<?php

use App\Http\Controllers\Api\OrganizationReportController;
use App\Http\Middleware\AuthenticateOrganizationApiKey;
use Illuminate\Support\Facades\Route;

/*
 * Reporting API: read-only, one organization per key. Every route needs a
 * key (AuthenticateOrganizationApiKey) and is rate limited per key
 * ("reporting-api" in AppServiceProvider). Documented on each
 * organization's API page (user.organizations.api).
 */
Route::prefix('v1')->middleware([AuthenticateOrganizationApiKey::class, 'throttle:reporting-api'])->group(function () {
    Route::get('/organization', [OrganizationReportController::class, 'organization'])->name('api.organization');
    Route::get('/teams', [OrganizationReportController::class, 'teams'])->name('api.teams');
    Route::get('/teams/{team}', [OrganizationReportController::class, 'team'])->whereNumber('team')->name('api.teams.show');
    Route::get('/teams/{team}/assessments', [OrganizationReportController::class, 'assessments'])->whereNumber('team')->name('api.teams.assessments');
});
