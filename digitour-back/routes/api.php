<?php

use App\Http\Controllers\ItemRedemptionHistoryController;
use App\Http\Controllers\DiscountRedemptionHistoryController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\AssignmentController;
use App\Http\Controllers\AssignmentTypeController;
use App\Http\Controllers\TouristController;
use App\Http\Controllers\WebContentController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PackController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\TemplateTypeController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\StatusController;
use App\Http\Controllers\BusinessCategoryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\CommuneController;
use App\Http\Controllers\ProvinceController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RegionController;

Route::prefix(config('api.version'))->group(function () {
    Route::get('/ping', function () {
        return response()->json([
            'success' => true,
            'message' => 'Digitour API working',
            'code' => 200,
            'data' => null,
        ], 200);
    });

//REST PARA REGION
Route::get('regions', [RegionController::class, 'index']);
Route::post('regions', [RegionController::class, 'store']);
Route::get('regions/{region}', [RegionController::class, 'show']);
Route::put('regions/{region}', [RegionController::class, 'update']);
Route::patch('regions/{region}', [RegionController::class, 'update']);
Route::delete('regions/{region}', [RegionController::class, 'destroy']);


 //REST PARA PROVINCE
Route::get('provinces', [ProvinceController::class, 'index']);
Route::post('provinces', [ProvinceController::class, 'store']);
Route::get('provinces/{province}', [ProvinceController::class, 'show']);
Route::put('provinces/{province}', [ProvinceController::class, 'update']);
Route::patch('provinces/{province}', [ProvinceController::class, 'update']);
Route::delete('provinces/{province}', [ProvinceController::class, 'destroy']);

    //REST PARA COMMUNE
    Route::get('communes', [CommuneController::class, 'index']);
    Route::post('communes', [CommuneController::class, 'store']);
    Route::get('communes/{commune}', [CommuneController::class, 'show']);
    Route::put('communes/{commune}', [CommuneController::class, 'update']);
    Route::patch('communes/{commune}', [CommuneController::class, 'update']);
    Route::delete('communes/{commune}', [CommuneController::class, 'destroy']);

    //REST PARA ROLE
    Route::get('roles', [RoleController::class, 'index']);
    Route::post('roles', [RoleController::class, 'store']);
    Route::get('roles/{role}', [RoleController::class, 'show']);
    Route::put('roles/{role}', [RoleController::class, 'update']);
    Route::patch('roles/{role}', [RoleController::class, 'update']);
    Route::delete('roles/{role}', [RoleController::class, 'destroy']);

    //REST PARA USER
    Route::get('users', [UserController::class, 'index']);
    Route::post('users', [UserController::class, 'store']);
    Route::get('users/{user}', [UserController::class, 'show']);
    Route::put('users/{user}', [UserController::class, 'update']);
    Route::patch('users/{user}', [UserController::class, 'update']);
    Route::delete('users/{user}', [UserController::class, 'destroy']);

    //REST PARA BUSINESSCATEGORY
    Route::get('business_categories', [BusinessCategoryController::class, 'index']);
    Route::post('business_categories', [BusinessCategoryController::class, 'store']);
    Route::get('business_categories/{businessCategory}', [BusinessCategoryController::class, 'show']);
    Route::put('business_categories/{businessCategory}', [BusinessCategoryController::class, 'update']);
    Route::patch('business_categories/{businessCategory}', [BusinessCategoryController::class, 'update']);
    Route::delete('business_categories/{businessCategory}', [BusinessCategoryController::class, 'destroy']);

    //REST PARA STATUS
    Route::get('statuses', [StatusController::class, 'index']);
    Route::post('statuses', [StatusController::class, 'store']);
    Route::get('statuses/{status}', [StatusController::class, 'show']);
    Route::put('statuses/{status}', [StatusController::class, 'update']);
    Route::patch('statuses/{status}', [StatusController::class, 'update']);
    Route::delete('statuses/{status}', [StatusController::class, 'destroy']);

    //REST PARA ORGANIZATION
    Route::get('organizations', [OrganizationController::class, 'index']);
    Route::post('organizations', [OrganizationController::class, 'store']);
    Route::get('organizations/{organization}', [OrganizationController::class, 'show']);
    Route::put('organizations/{organization}', [OrganizationController::class, 'update']);
    Route::patch('organizations/{organization}', [OrganizationController::class, 'update']);
    Route::delete('organizations/{organization}', [OrganizationController::class, 'destroy']);

    //REST PARA BUSINESS
    Route::get('businesses', [BusinessController::class, 'index']);
    Route::post('businesses', [BusinessController::class, 'store']);
    Route::get('businesses/{business}', [BusinessController::class, 'show']);
    Route::put('businesses/{business}', [BusinessController::class, 'update']);
    Route::patch('businesses/{business}', [BusinessController::class, 'update']);
    Route::delete('businesses/{business}', [BusinessController::class, 'destroy']);

    //REST PARA TEMPLATETYPE
    Route::get('template_types', [TemplateTypeController::class, 'index']);
    Route::post('template_types', [TemplateTypeController::class, 'store']);
    Route::get('template_types/{templateType}', [TemplateTypeController::class, 'show']);
    Route::put('template_types/{templateType}', [TemplateTypeController::class, 'update']);
    Route::patch('template_types/{templateType}', [TemplateTypeController::class, 'update']);
    Route::delete('template_types/{templateType}', [TemplateTypeController::class, 'destroy']);

    //REST PARA TEMPLATE
    Route::get('templates', [TemplateController::class, 'index']);
    Route::post('templates', [TemplateController::class, 'store']);
    Route::get('templates/{template}', [TemplateController::class, 'show']);
    Route::put('templates/{template}', [TemplateController::class, 'update']);
    Route::patch('templates/{template}', [TemplateController::class, 'update']);
    Route::delete('templates/{template}', [TemplateController::class, 'destroy']);

    //REST PARA PACK
    Route::get('packs', [PackController::class, 'index']);
    Route::post('packs', [PackController::class, 'store']);
    Route::get('packs/{pack}', [PackController::class, 'show']);
    Route::put('packs/{pack}', [PackController::class, 'update']);
    Route::patch('packs/{pack}', [PackController::class, 'update']);
    Route::delete('packs/{pack}', [PackController::class, 'destroy']);

    //REST PARA EVENT
    Route::get('events', [EventController::class, 'index']);
    Route::post('events', [EventController::class, 'store']);
    Route::get('events/{event}', [EventController::class, 'show']);
    Route::put('events/{event}', [EventController::class, 'update']);
    Route::patch('events/{event}', [EventController::class, 'update']);
    Route::delete('events/{event}', [EventController::class, 'destroy']);

    //REST PARA WEBCONTENT
    Route::get('web_contents', [WebContentController::class, 'index']);
    Route::post('web_contents', [WebContentController::class, 'store']);
    Route::get('web_contents/{webContent}', [WebContentController::class, 'show']);
    Route::put('web_contents/{webContent}', [WebContentController::class, 'update']);
    Route::patch('web_contents/{webContent}', [WebContentController::class, 'update']);
    Route::delete('web_contents/{webContent}', [WebContentController::class, 'destroy']);

    //REST PARA TOURIST
    Route::get('tourists', [TouristController::class, 'index']);
    Route::post('tourists', [TouristController::class, 'store']);
    Route::get('tourists/{tourist}', [TouristController::class, 'show']);
    Route::put('tourists/{tourist}', [TouristController::class, 'update']);
    Route::patch('tourists/{tourist}', [TouristController::class, 'update']);
    Route::delete('tourists/{tourist}', [TouristController::class, 'destroy']);

    //REST PARA ASSIGNMENTTYPE
    Route::get('assignment_types', [AssignmentTypeController::class, 'index']);
    Route::post('assignment_types', [AssignmentTypeController::class, 'store']);
    Route::get('assignment_types/{assignmentType}', [AssignmentTypeController::class, 'show']);
    Route::put('assignment_types/{assignmentType}', [AssignmentTypeController::class, 'update']);
    Route::patch('assignment_types/{assignmentType}', [AssignmentTypeController::class, 'update']);
    Route::delete('assignment_types/{assignmentType}', [AssignmentTypeController::class, 'destroy']);

    //REST PARA ASSIGNMENT
    Route::get('assignments', [AssignmentController::class, 'index']);
    Route::post('assignments', [AssignmentController::class, 'store']);
    Route::get('assignments/{assignment}', [AssignmentController::class, 'show']);
    Route::put('assignments/{assignment}', [AssignmentController::class, 'update']);
    Route::patch('assignments/{assignment}', [AssignmentController::class, 'update']);
    Route::delete('assignments/{assignment}', [AssignmentController::class, 'destroy']);

    //REST PARA REGISTRATION
    Route::get('registrations', [RegistrationController::class, 'index']);
    Route::post('registrations', [RegistrationController::class, 'store']);
    Route::get('registrations/{registration}', [RegistrationController::class, 'show']);
    Route::put('registrations/{registration}', [RegistrationController::class, 'update']);
    Route::patch('registrations/{registration}', [RegistrationController::class, 'update']);
    Route::delete('registrations/{registration}', [RegistrationController::class, 'destroy']);

    //REST PARA DISCOUNTREDEMPTIONHISTORY
    Route::get('discount_redemption_histories', [DiscountRedemptionHistoryController::class, 'index']);
    Route::post('discount_redemption_histories', [DiscountRedemptionHistoryController::class, 'store']);
    Route::get('discount_redemption_histories/{discountRedemptionHistory}', [DiscountRedemptionHistoryController::class, 'show']);
    Route::put('discount_redemption_histories/{discountRedemptionHistory}', [DiscountRedemptionHistoryController::class, 'update']);
    Route::patch('discount_redemption_histories/{discountRedemptionHistory}', [DiscountRedemptionHistoryController::class, 'update']);
    Route::delete('discount_redemption_histories/{discountRedemptionHistory}', [DiscountRedemptionHistoryController::class, 'destroy']);

    //REST PARA ITEMREDEMPTIONHISTORY
    Route::get('item_redemption_histories', [ItemRedemptionHistoryController::class, 'index']);
    Route::post('item_redemption_histories', [ItemRedemptionHistoryController::class, 'store']);
    Route::get('item_redemption_histories/{itemRedemptionHistory}', [ItemRedemptionHistoryController::class, 'show']);
    Route::put('item_redemption_histories/{itemRedemptionHistory}', [ItemRedemptionHistoryController::class, 'update']);
    Route::patch('item_redemption_histories/{itemRedemptionHistory}', [ItemRedemptionHistoryController::class, 'update']);
    Route::delete('item_redemption_histories/{itemRedemptionHistory}', [ItemRedemptionHistoryController::class, 'destroy']);
});