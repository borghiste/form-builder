<?php



use App\Models\Invitation;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use App\Http\Controllers\AuthController;
use App\Mail\InvitationMail;
use App\Http\Controllers\InvitationController;


//VERIFY EMAIL
Route::get('/verify.email/{user}', [AuthController::class, 'verifyUser'])->name('verify.email')->middleware('signed');



// INVITATION ACCEPTANCE

Route::get('/invitations/{token}/accept', [InvitationController::class, 'acceptInvitation'])
    ->middleware('signed')
    ->name('invitations.accept');


Route::get('/', function () {
    return view('welcome');
});





