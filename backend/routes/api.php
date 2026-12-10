<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\FormController;
use App\Http\Controllers\FormEntriesController;
use App\Http\Controllers\FormEntryController;
use App\Http\Controllers\FormListController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\RegisterController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public routes (no authentication required)
|--------------------------------------------------------------------------
*/

// First sign up: creates the user and the associated organization
Route::middleware('throttle:5,1')->post('register', [AuthController::class, 'registerUser']);

// Registration through an invitation
Route::middleware('throttle:5,1')->post('register-invitation', [RegisterController::class, 'registerInvitation']);

Route::middleware('throttle:3,1')->post('request-new-magic-link', [AuthController::class, 'requestNewMagicLink']);

// Authentication
Route::middleware(['web', 'throttle:5,1'])->post('login', [AuthController::class, 'login'])->name('login');

/*
|--------------------------------------------------------------------------
| Protected routes (auth:sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth:sanctum', EnsureUserIsActive::class])->group(function () {

    // Current user
    Route::get('user', [AuthController::class, 'getAuthenticatedUser']);
    Route::post('logout', [AuthController::class, 'logout']);

    // Invitations
    Route::prefix('invitations')->name('invitations.')->group(function () {
        Route::get('/', [InvitationController::class, 'getInvitations'])->name('index')->middleware('can:send-invitations');
        Route::post('/sendinvite', [InvitationController::class, 'sendInvitations'])->name('send')->middleware('can:send-invitations');
        Route::post('/{token}/accept', [InvitationController::class, 'acceptInvitation'])->name('accept');
    });

    // Forms
    Route::prefix('forms')->group(function () {
        Route::get('/', [FormListController::class, 'getFormList']);
        Route::post('/', [FormController::class, 'createNewForm']);

        Route::get('/entries', [FormEntriesController::class, 'getAllFormsEntries']);
        Route::delete('/entries/{entry}', [FormEntryController::class, 'deleteFormEntry']);

        Route::get('/{form}', [FormController::class, 'getForm']);
        Route::put('/{form}', [FormController::class, 'updateForm']);
        Route::delete('/{form}', [FormListController::class, 'deleteForm']);

        // entries
        Route::get('/{form}/entries', [FormEntriesController::class, 'getFormsEntriesByForm']);
        Route::post('/{form}/entries', [FormEntryController::class, 'submitFormEntry']);
    });
});