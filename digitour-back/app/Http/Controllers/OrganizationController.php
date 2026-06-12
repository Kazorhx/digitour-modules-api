<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Models\WebContent;
use Illuminate\Http\Request;
use App\Support\HomeItemsHelper;

class OrganizationController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Organization list retrieved successfully.');
    }

    public function store(StoreOrganizationRequest $request)
    {
        $organization = Organization::create([
            'name' => $request->name,
            'commune_id' => $request->commune_id,
            'responsible_user_id' => $request->responsible_user_id,
        ]);

        WebContent::create([
            'organization_id' => $organization->id,
            'slug' => "organization-{$organization->id}-display",
            'display_config' => [],
        ]);

        return $this->success($organization, 'Organization created successfully.', 201);
    }

    public function show(Organization $organization)
    {
        return $this->success($organization, 'Organization retrieved successfully.');
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization)
    {
        $organization->update($request->validated());

        return $this->success($organization, 'Organization updated successfully.');
    }

    public function destroy(Organization $organization)
    {
        return $this->success(null, 'Organization deleted successfully.');
    }

    public function display(Organization $organization)
    {
        $organization->load('commune.province.region');

        $webContent = WebContent::where('organization_id', $organization->id)->first();

        return $this->success([
            'name' => $organization->name,
            'region' => [
                'id' => $organization->commune?->province?->region?->id,
                'name' => $organization->commune?->province?->region?->name,
            ],
            'display_config' => $webContent->display_config ?? [],
        ], 'Información visual de la organización cargada exitosamente.');
    }

    public function updateDisplay(Request $request, Organization $organization)
    {
        $request->validate([
            'name_color' => 'sometimes|nullable|string|max:20',
            'slogan' => 'sometimes|nullable|string|max:255',
            'main_activities' => 'sometimes|nullable|string|max:255',
        ]);

        $webContent = WebContent::firstOrCreate([
            'organization_id' => $organization->id,
            'business_id' => null,
            'pack_id' => null,
            'event_id' => null,
        ], [
            'slug' => "organization-{$organization->id}-display",
            'display_config' => [],
        ]);

        $displayConfig = $webContent->display_config ?? [];

        if ($request->has('name_color')) {
            $displayConfig['name_color'] = $request->input('name_color');
        }

        if ($request->has('slogan')) {
            $displayConfig['slogan'] = $request->input('slogan');
        }

        if ($request->has('main_activities')) {
            $displayConfig['main_activities'] = $request->input('main_activities');
        }

        $webContent->display_config = $displayConfig;
        $webContent->save();

        $organization->load('commune.province.region');

        return $this->success([
            'name' => $organization->name,
            'region' => [
                'id' => $organization->commune?->province?->region?->id,
                'name' => $organization->commune?->province?->region?->name,
            ],
            'display_config' => $webContent->display_config ?? [],
        ], 'Información visual de la organización actualizada exitosamente.');
    }

    public function getPresentation(Organization $organization)
    {
        $webContent = WebContent::where('organization_id', $organization->id)
            ->where('slug', "organization-{$organization->id}-presentation")
            ->first();

        return $this->success([
            'title' => $webContent?->title,
            'description' => $webContent?->text_1,
        ], 'Presentación de la organización cargada exitosamente.');
    }

    public function updatePresentation(Request $request, Organization $organization)
    {
        $validated = $request->validate([
            'title' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
        ]);

        $webContent = WebContent::where('organization_id', $organization->id)
            ->where('slug', "organization-{$organization->id}-presentation")
            ->first();

        if (! $webContent) {
            return $this->error('No existe una presentación configurada para esta organización.', 404);
        }

        $data = [];

        if (array_key_exists('title', $validated)) {
            $data['title'] = $validated['title'];
        }

        if (array_key_exists('description', $validated)) {
            $data['text_1'] = $validated['description'];
        }

        if (! empty($data)) {
            $webContent->update($data);
            $webContent->refresh();
        }

        return $this->success([
            'title' => $webContent->title,
            'description' => $webContent->text_1,
        ], 'Presentación de la organización actualizada exitosamente.');
    }

    public function homeItems(Organization $organization)
    {
        return $this->success(
            HomeItemsHelper::getItems($organization),
            'Items del home cargados exitosamente.'
        );
    }
}