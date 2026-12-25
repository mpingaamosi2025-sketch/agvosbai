<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AiController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| The AI Assistant is a client-side single-page interface driven by Alpine.js
| stores (theme, sidebar state, conversations, dialogs, toasts). All screens
| (welcome state, active conversation, preferences, about, search, delete
| confirmation, toasts) are rendered as states/dialogs within the main chat
| view, so a single entry route serves the entire application.
|
| Admin routes manage AI model configurations (provider, model, API key).
|
*/

Route::get('/', function () {
    return response(view('chat'))
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', '0');
})->name('chat');

Route::get('/chat/{any}', function () {
    return response(view('chat'))
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
        ->header('Pragma', 'no-cache')
        ->header('Expires', '0');
})->where('any', '.*')->name('chat.fallback');

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
|
| Manual login/logout + laravel/ui password reset routes.
| Self-registration and email verification are disabled:
| only seeded/invited accounts can access the application.
|
*/

// Login/Logout
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Password Reset (from laravel/ui)
Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');

/*
|--------------------------------------------------------------------------
| Admin Routes — AI Model Configurations (admin only)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/configs', [AdminController::class, 'configsIndex'])->name('configs');
        Route::post('/configs', [AdminController::class, 'store'])->name('configs.store');
        Route::post('/configs/discover-models', [AdminController::class, 'discoverModels'])
            ->middleware('throttle:10,1')
            ->name('configs.discover-models');
        Route::put('/configs/{config}', [AdminController::class, 'update'])->name('configs.update');
        Route::delete('/configs/{config}', [AdminController::class, 'destroy'])->name('configs.destroy');
    });

/*
|--------------------------------------------------------------------------
| AI API Routes
|--------------------------------------------------------------------------
|
| The default-config endpoint is intentionally unauthenticated so the
| chat page (which is also unauthenticated) can discover the default AI
| model. publicConfig() never exposes the api_key, so this is safe for
| guests. Stream/generate are available to the public chat and are
| protected by normal web CSRF/session middleware.
*/

Route::prefix('api/ai')
    ->group(function () {
        Route::get('/default-config', [AiController::class, 'defaultConfig']);
    });

Route::prefix('api/ai')
    ->group(function () {
        Route::post('/stream', [AiController::class, 'stream']);
        Route::post('/generate', [AiController::class, 'generate']);
    });
