<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrganizationRequest;
use App\Http\Requests\UpdateOrganizationRequest;
use App\Models\Organization;
use App\Models\WebContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\HomeItemsHelper;

class OrganizationController extends BaseApiController
{
    public function index()
    {
        return $this->success([], 'Lista de organizaciones cargada exitosamente.');
    }

    public function store(StoreOrganizationRequest $request)
    {
        $organizationExists = Organization::where('name', $request->name)
            ->where('commune_id', $request->commune_id)
            ->exists();

        if ($organizationExists) {
            return $this->error(
                'Ya existe una organización con este nombre en la comuna seleccionada.',
                422
            );
        }

        $organization = DB::transaction(function () use ($request) {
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

            WebContent::create([
                'organization_id' => $organization->id,
                'slug' => "organization-{$organization->id}-presentation",
            ]);

            return $organization;
        });

        return $this->success(
            $organization,
            'Organización creada exitosamente.',
            201
        );
    }

    public function show(Organization $organization)
    {
        return $this->success($organization, 'Organización cargada exitosamente.');
    }

    public function update(UpdateOrganizationRequest $request, Organization $organization)
    {
        $organization->update($request->validated());

        return $this->success($organization, 'Organización actualizada exitosamente.');
    }

    public function destroy(Organization $organization)
    {
        return $this->success(null, 'Organización eliminada exitosamente.');
    }

    public function display(Organization $organization)
    {
        $organization->load('commune.province.region');

        $webContent = WebContent::where('organization_id', $organization->id)
            ->where('slug', "organization-{$organization->id}-display")
            ->first();

        return $this->success([
            'name' => $organization->name,
            'region' => [
                'id' => $organization->commune?->province?->region?->id,
                'name' => $organization->commune?->province?->region?->name,
            ],
            'display_config' => $webContent?->display_config ?? [],
        ], 'Información visual de la organización cargada exitosamente.');
    }

    public function updateDisplay(Request $request, Organization $organization)
    {
        $request->validate([
            'name_color' => 'sometimes|nullable|string|max:20',
            'slogan' => 'sometimes|nullable|string|max:255',
            'main_activities' => 'sometimes|nullable|string|max:255',
        ]);

        $webContent = WebContent::firstOrCreate(
            [
                'organization_id' => $organization->id,
                'slug' => "organization-{$organization->id}-display",
            ],
            [
                'display_config' => [],
            ]
        );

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
            'url_address' => $webContent?->text_2,
        ], 'Presentación de la organización cargada exitosamente.');
    }

    public function updatePresentation(Request $request, Organization $organization)
    {
        $validated = $request->validate([
            'title' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
            'url_address' => 'sometimes|nullable|string',
        ]);

        $webContent = WebContent::firstOrCreate(
            [
                'organization_id' => $organization->id,
                'slug' => "organization-{$organization->id}-presentation",
            ]
        );

        $data = [];

        if (array_key_exists('title', $validated)) {
            $data['title'] = $validated['title'];
        }

        if (array_key_exists('description', $validated)) {
            $data['text_1'] = $validated['description'];
        }

        if (array_key_exists('url_address', $validated)) {
            $data['text_2'] = $validated['url_address'];
        }

        if (! empty($data)) {
            $webContent->update($data);
            $webContent->refresh();
        }

        return $this->success([
            'title' => $webContent->title,
            'description' => $webContent->text_1,
            'url_address' => $webContent->text_2,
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