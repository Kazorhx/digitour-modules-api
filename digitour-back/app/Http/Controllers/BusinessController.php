<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBusinessRequest;
use App\Http\Requests\UpdateBusinessRequest;
use App\Models\Business;

class BusinessController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Business list retrieved successfully.');
    }

    public function store(StoreBusinessRequest $request)
    {
        return $this->success(null, 'Business created successfully.', 201);
    }

    public function show(Business $business)
    {
        return $this->success($business, 'Business retrieved successfully.');
    }

    public function update(UpdateBusinessRequest $request, Business $business)
    {
        return $this->success($business, 'Business updated successfully.');
    }

    public function destroy(Business $business)
    {
        return $this->success(null, 'Business deleted successfully.');
    }

    public function publicProfile(Business $business)
    {
        $business->load([
            'organization',
            'category',
            'status',
            'webContents' => function ($query) use ($business) {
                $query->where('slug', 'business-' . $business->id . '-public-profile');
            },
        ]);

        $profile = $business->webContents->first();

        return $this->success([
            'id' => $business->id,
            'organization' => $business->organization?->name,
            'category' => $business->category?->name,
            'status' => $business->status?->name,
            'profile' => [
                'title' => $profile?->title,
                'header' => $profile?->header,
                'text_1' => $profile?->text_1,
                'text_2' => $profile?->text_2,
                'text_3' => $profile?->text_3,
                'contact_details' => $profile?->contact_details,
                'social_media' => $profile?->social_media,
                'slug' => $profile?->slug,
            ],
        ], 'Perfil publico obtenido correctamente');
    }
}
