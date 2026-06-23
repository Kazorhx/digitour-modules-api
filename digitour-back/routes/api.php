<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

use App\Http\Controllers\UserController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\BusinessCategoryController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\PackController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\WebContentController;
use App\Http\Controllers\TouristController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\CommuneController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\DiscountRedemptionHistoryController;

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

    // TOURIST PUBLIC
    Route::get('tourists/ranks/search-by-nickname', [TouristController::class, 'searchTouristRankByNickname']);
    Route::get('tourists/ranks/by-rank', [TouristController::class, 'getTouristRankingsByRank']);
    
    // BUSINESS CATEGORIES PUBLIC
    Route::get('business-categories', [BusinessCategoryController::class, 'index']);

    // STATUS PUBLIC
    Route::get('statuses', [StatusController::class, 'index']); 

    // COMMUNE PUBLIC
    Route::get('/communes', [CommuneController::class, 'index']);

    // ORGANIZATIONS PUBLIC
    Route::get('organizations/{organization}/display', [OrganizationController::class, 'display']);
    Route::get('organizations/{organization}/presentation', [OrganizationController::class, 'getPresentation']);
    Route::get('organizations/{organization}/home-items', [OrganizationController::class, 'homeItems']);

    // BUSINESS PUBLIC
    Route::get('businesses', [BusinessController::class, 'index']);
    Route::get('businesses/profiles', [BusinessController::class, 'indexBusinessProfiles']);
    Route::get('businesses/{business}', [BusinessController::class, 'show']);
    Route::get('businesses/{business}/public-profile', [BusinessController::class, 'publicProfile']);

    // EVENT PUBLIC
    Route::get('businesses/{business}/events', [EventController::class, 'index']);
    Route::get('businesses/{business}/events/{event}', [EventController::class, 'show'])->whereNumber('event');

    // PACK PUBLIC
    Route::get('businesses/{business}/packs', [PackController::class, 'index']);
    Route::get('businesses/{business}/packs/{pack}', [PackController::class, 'show']);

    // PROMOTION PUBLIC
    Route::get('businesses/{business}/promotions', [PromotionController::class, 'index']);
    Route::get('businesses/{business}/promotions/{promotionId}', [PromotionController::class, 'show'])->whereNumber('promotionId');

    // SERVICE PUBLIC
    Route::get('businesses/{business}/services', [ServiceController::class, 'index']);
    Route::get('businesses/{business}/services/{serviceId}', [ServiceController::class, 'show']);

    // WEB CONTENT PUBLIC
    Route::get('web-contents', [WebContentController::class, 'index']);
    Route::get('web-contents/{webContent}', [WebContentController::class, 'show']);

    // RUTAS PRIVADAS
    Route::middleware('auth:sanctum')->group(function () {

        // AUTH PRIVATE
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me/user/{user}', [AuthController::class, 'meUser']);
        Route::get('me/tourist/{tourist}', [AuthController::class, 'meTourist']);
        Route::post('business-admin/register-link', [AuthController::class, 'sendBusinessAdminRegistrationLink']);

        // EVENT PRIVATE (TURISTA)
        Route::get('businesses/{business}/events/{event}/registered-tourists', [EventController::class, 'registeredTourists']);
        Route::delete('events/{event}/tourists/{tourist}/registration',[RegistrationController::class, 'cancelEventRegistration']);
        
        // TOURIST PRIVATE
        Route::get('/tourists', [TouristController::class, 'index']);
        Route::get('tourist/profile', [TouristController::class, 'show']);
        Route::get('tourists/by-code/{tourist:code}', [TouristController::class, 'searchByCode']);
        Route::get('tourists/{tourist}/rank', [TouristController::class, 'showTouristRank'])->whereNumber('tourist');
        Route::patch('tourists/{tourist}/profile', [TouristController::class, 'update']);
        Route::get('tourists/{tourist}/point-movements', [TouristController::class, 'pointMovements']);
        Route::post('businesses/{business}/events/{event}/tourists/{tourist}/registrations',[RegistrationController::class, 'registerTouristToEvent'])->whereNumber('business')->whereNumber('event')->whereNumber('tourist');
        Route::get('tourists/{tourist}/registered-events', [TouristController::class, 'registeredEventCards']);
        Route::get('businesses/{business}/tourists/{tourist}/registered-events',[TouristController::class, 'businessRegisteredEventCards'])->whereNumber('business')->whereNumber('tourist');
        
        // ASSIGNMENT PRIVATE
        Route::post('businesses/{business}/tourists/{tourist}/assignments/consumption', [AssignmentController::class, 'assignConsumptionPoints']);
        Route::get('zone-admin/dashboard/point-assignments', [AssignmentController::class, 'zonePointAssignmentsTable']);
        Route::post('businesses/{business}/events/{event}/tourists/{tourist}/assignments/event-attendance',[AssignmentController::class, 'assignEventAttendancePoints'])->whereNumber('business')->whereNumber('event')->whereNumber('tourist');
        Route::post('businesses/{business}/tourists/{tourist}/assignments/referral-sent', [AssignmentController::class, 'assignReferralSentPoints'])->whereNumber('business')->whereNumber('tourist');
        
        // USERS PRIVATE
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::patch('users/{user}', [UserController::class, 'update']);
        Route::delete('users/{user}', [UserController::class, 'destroy']);
        Route::get('business-admins/{user}', [UserController::class, 'showBusinessAdmin']);
        Route::patch('business-admins/{user}', [UserController::class, 'updateBusinessAdmin']);
        Route::get('zone-admin/dashboard/metrics', [UserController::class, 'zoneDashboardMetrics']);
        Route::get('zone-admin/dashboard/business-activity', [UserController::class, 'zoneBusinessActivityTable']);

        // ORGANIZATIONS PRIVATE
        Route::get('organizations', [OrganizationController::class, 'index']);
        Route::post('organizations', [OrganizationController::class, 'store']);
        Route::get('organizations/{organization}', [OrganizationController::class, 'show']);
        Route::put('organizations/{organization}', [OrganizationController::class, 'update']);
        Route::delete('organizations/{organization}', [OrganizationController::class, 'destroy']);
        Route::patch('organizations/{organization}/display', [OrganizationController::class, 'updateDisplay']);
        Route::patch('organizations/{organization}/presentation', [OrganizationController::class, 'updatePresentation']);

        // BUSINESS PRIVATE
        Route::post('businesses', [BusinessController::class, 'store']);
        Route::put('businesses/{business}', [BusinessController::class, 'update']);
        Route::delete('businesses/{business}', [BusinessController::class, 'destroy']);
        Route::patch('businesses/{business}/public-profile', [BusinessController::class, 'updatePublicProfile']);
        Route::post('businesses/{business}/public-profile/images', [BusinessController::class, 'updatePublicProfileImages']);
        Route::delete('businesses/{business}/public-profile/images', [BusinessController::class, 'deletePublicProfileImage']);

        // EVENT PRIVATE
        Route::post('businesses/{business}/events', [EventController::class, 'store']);
        Route::put('businesses/{business}/events/{event}', [EventController::class, 'update']);
        Route::post('businesses/{business}/events/{event}/main-image', [EventController::class, 'updateMainImage']);
        Route::delete('businesses/{business}/events/{event}', [EventController::class, 'destroy']);
        Route::post('businesses/{business}/events/{event}/restore', [EventController::class, 'restore']);
        Route::get('businesses/{business}/events/available-for-registration',[EventController::class, 'availableEventsForRegistration']);

        // PACK PRIVATE
        Route::post('businesses/{business}/packs', [PackController::class, 'store']);
        Route::put('businesses/{business}/packs/{pack}', [PackController::class, 'update']);
        Route::post('businesses/{business}/packs/{pack}/main-image', [PackController::class, 'updateMainImage']);
        Route::delete('businesses/{business}/packs/{pack}', [PackController::class, 'destroy']);
        Route::post('businesses/{business}/packs/{pack}/restore', [PackController::class, 'restore']);

        // PROMOTION PRIVATE
        Route::post('businesses/{business}/promotions', [PromotionController::class, 'store']);
        Route::put('businesses/{business}/promotions/{promotionId}', [PromotionController::class, 'update']);
        Route::post('businesses/{business}/promotions/{promotionId}/main-image', [PromotionController::class, 'updateMainImage']);
        Route::delete('businesses/{business}/promotions/{promotionId}', [PromotionController::class, 'destroy']);
        Route::post('businesses/{business}/promotions/{promotionId}/restore', [PromotionController::class, 'restore']);
        Route::get('businesses/{business}/promotions/available-for-redemption',[PromotionController::class, 'availablePromotionsForRedemption']);
        
        // SERVICE PRIVATE
        Route::post('businesses/{business}/services', [ServiceController::class, 'store']);
        Route::put('businesses/{business}/services/{serviceId}', [ServiceController::class, 'update']);
        Route::post('businesses/{business}/services/{serviceId}/main-image', [ServiceController::class, 'updateMainImage']);
        Route::delete('businesses/{business}/services/{serviceId}', [ServiceController::class, 'destroy']);
        Route::post('businesses/{business}/services/{serviceId}/restore', [ServiceController::class, 'restore']);

        // CANJE DE PROMOCION PRIVATE
        Route::post('businesses/{business}/promotions/{promotionId}/tourists/{tourist}/redeem', [DiscountRedemptionHistoryController::class, 'redeemPromotion'])->whereNumber('business')->whereNumber('promotionId')->whereNumber('tourist');
        
        // WEB CONTENT PRIVATE
        Route::post('web-contents', [WebContentController::class, 'store']);
        Route::put('web-contents/{webContent}', [WebContentController::class, 'update']);
        Route::delete('web-contents/{webContent}', [WebContentController::class, 'destroy']);

    });
});