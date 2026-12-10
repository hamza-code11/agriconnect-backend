<?php

// use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Mail\PasswordResetOtpMail;





Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/user', [AuthController::class, 'updateProfile']);
    Route::post('/verify-password', [AuthController::class, 'verifyPassword']);
    Route::put('/change-password', [AuthController::class, 'updatePassword']);
    Route::post('/logout', [AuthController::class, 'logout']);
});


// public 





// auth required
Route::middleware('auth:sanctum')->group(function () {

});



Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {


    Route::get('/users', [AuthController::class, 'getAllUsers']);
    Route::delete('/users/{id}', [AuthController::class, 'deleteUser']);
    Route::patch('/users/{id}/toggle-status', [AuthController::class, 'toggleUserStatus']);
    Route::patch('/users/{id}/status', [AuthController::class, 'updateUserStatus']);

    Route::get('/dashboard-stats', [AuthController::class, 'getDashboardStats']);

});






// Route::get('/test-email', function () {
//     Mail::to('ahmedmalik30600@gmail.com')->send(
//         new PasswordResetOtpMail('583214')
//     );

//     return response()->json([
//         'message' => 'Test email sent successfully.',
//     ]);
// });

