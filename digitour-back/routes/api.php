<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

use App\Http\Controllers\UserController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\PackController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\WebContentController;
use App\Http\Controllers\TouristController;
use App\Http\Controllers\RegistrationController;

Route::prefix(config('api.version'))->group(function () {

    // AUTH PUBLIC
    Route::post('login-admin', [AuthController::class, 'loginAdmin']);
    Route::post('login-tourist', [AuthController::class, 'loginTourist']);
    Route::post('register-tourist', [AuthController::class, 'registerTourist']);
    Route::post('business-admin/register-complete', [AuthController::class, 'completeBusinessAdminRegistration']);
    Route::post('users/forgot-password', [AuthController::class, 'sendUserResetPasswordLink']);
    Route::post('users/reset-password', [AuthController::class, 'resetUserPassword']);
    Route::post('tourists/forgot-password', [AuthController::class, 'sendTouristResetPasswordLink']);
    Route::post('tourists/reset-password', [AuthController::class, 'resetTouristPassword']);

    // BUSINESS PUBLIC
    Route::get('businesses', [BusinessController::class, 'index']);
    Route::get('businesses/{business}', [BusinessController::class, 'show']);

    // EVENT PUBLIC
    Route::get('events', [EventController::class, 'index']);
    Route::get('events/{event}', [EventController::class, 'show']);

    // PACK PUBLIC
    Route::get('packs', [PackController::class, 'index']);
    Route::get('packs/{pack}', [PackController::class, 'show']);

    // WEB CONTENT PUBLIC
    Route::get('web-contents', [WebContentController::class, 'index']);
    Route::get('web-contents/{webContent}', [WebContentController::class, 'show']);

    // RUTAS PRIVADAS
    Route::middleware('auth:sanctum')->group(function () {

        // AUTH PRIVATE
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me/user', [AuthController::class, 'meUser']);
        Route::get('me/tourist', [AuthController::class, 'meTourist']);
        Route::post('business-admin/register-link', [AuthController::class, 'sendBusinessAdminRegistrationLink']);

        // EVENT PRIVATE (TURISTA)
        Route::post('registrations', [RegistrationController::class, 'store']);

        // TOURIST PRIVATE
        Route::get('tourist/profile', [TouristController::class, 'show']);

        // USERS PRIVATE
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::put('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);

        // ORGANIZATIONS PRIVATE
        Route::get('organizations', [OrganizationController::class, 'index']);
        Route::post('organizations', [OrganizationController::class, 'store']);
        Route::get('organizations/{organization}', [OrganizationController::class, 'show']);
        Route::put('organizations/{organization}', [OrganizationController::class, 'update']);
        Route::delete('organizations/{organization}', [OrganizationController::class, 'destroy']);

        // BUSINESS PRIVATE
        Route::post('businesses', [BusinessController::class, 'store']);
        Route::put('businesses/{business}', [BusinessController::class, 'update']);
        Route::delete('businesses/{business}', [BusinessController::class, 'destroy']);

        // EVENT PRIVATE
        Route::post('events', [EventController::class, 'store']);
        Route::put('events/{event}', [EventController::class, 'update']);
        Route::delete('events/{event}', [EventController::class, 'destroy']);

        // PACK PRIVATE
        Route::post('packs', [PackController::class, 'store']);
        Route::put('packs/{pack}', [PackController::class, 'update']);
        Route::delete('packs/{pack}', [PackController::class, 'destroy']);

        // WEB CONTENT PRIVATE
        Route::post('web-contents', [WebContentController::class, 'store']);
        Route::put('web-contents/{webContent}', [WebContentController::class, 'update']);
        Route::delete('web-contents/{webContent}', [WebContentController::class, 'destroy']);

    });

});