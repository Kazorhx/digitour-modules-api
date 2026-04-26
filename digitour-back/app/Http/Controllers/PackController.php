<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePackRequest;
use App\Http\Requests\UpdatePackRequest;
use App\Models\Business;
use App\Models\Pack;
use App\Models\WebContent;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PackController extends BaseApiController
{
    public function index(Business $business)
    {
        $packs = Pack::query()
            ->select(['id', 'business_id', 'name'])
            ->where('business_id', $business->id)
            ->where('softdeleted', false)
            ->orderBy('id', 'desc')
            ->get();

        $webContents = WebContent::query()
            ->select(['pack_id', 'title', 'header'])
            ->whereIn('pack_id', $packs->pluck('id'))
            ->get()
            ->keyBy('pack_id');

        $rows = $packs->map(function ($pack) use ($business, $webContents) {
            $webContent = $webContents->get($pack->id);

            return [
                'id' => $pack->id,
                'title' => $webContent?->title ?? $pack->name,
                'header' => $webContent?->header,
                'main_image_url' => ImageStorageService::getMainImageUrl(
                    ImagePathHelper::packBase($business->id, $pack->id)
                ),
            ];
        })->values();

        return $this->success($rows, 'Listado de packs cargado exitosamente.');
    }

    public function store(StorePackRequest $request, Business $business)
    {
        $request->validate([
            'main_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        DB::beginTransaction();

        try {
            $pack = Pack::create([
                'business_id' => $business->id,
                'name' => $request->title,
                'softdeleted' => false,
            ]);

            WebContent::create([
                'business_id' => $business->id,
                'pack_id' => $pack->id,
                'title' => $request->title,
                'header' => $request->header,
                'text_1' => $request->text_1,
                'text_2' => $request->text_2,
                'text_3' => $request->text_3,
                'slug' => Str::slug($request->input('slug') ?: $request->title),
            ]);

            $basePath = ImagePathHelper::packBase($business->id, $pack->id);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            DB::commit();

            return $this->success([
                'id' => $pack->id,
                'title' => $request->title,
                'header' => $request->header,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ], 'Pack creado exitosamente.', 201);
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se pudo crear el pack.', 500);
        }
    }

    public function show(Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        if ((bool) $pack->softdeleted === true) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $webContent = WebContent::query()
            ->where('pack_id', $pack->id)
            ->first();

        return $this->success([
            'id' => $pack->id,
            'business_id' => (int) $pack->business_id,
            'title' => $webContent?->title ?? $pack->name,
            'header' => $webContent?->header,
            'text_1' => $webContent?->text_1,
            'text_2' => $webContent?->text_2,
            'text_3' => $webContent?->text_3,
            'slug' => $webContent?->slug,
            'main_image_url' => ImageStorageService::getMainImageUrl(
                ImagePathHelper::packBase($business->id, $pack->id)
            ),
            'softdeleted' => (bool) $pack->softdeleted,
        ], 'Pack cargado exitosamente.');
    }

    public function update(UpdatePackRequest $request, Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        DB::beginTransaction();

        try {
            $pack->update([
                'name' => $request->title,
            ]);

            $webContent = WebContent::query()
                ->firstOrNew(['pack_id' => $pack->id]);

            $webContent->business_id = $business->id;
            $webContent->pack_id = $pack->id;
            $webContent->title = $request->title;
            $webContent->header = $request->header;
            $webContent->text_1 = $request->text_1;
            $webContent->text_2 = $request->text_2;
            $webContent->text_3 = $request->text_3;
            $webContent->slug = Str::slug($request->input('slug') ?: $request->title);
            $webContent->save();

            DB::commit();

            return $this->success([
                'id' => $pack->id,
                'title' => $webContent->title,
                'header' => $webContent->header,
                'main_image_url' => ImageStorageService::getMainImageUrl(
                    ImagePathHelper::packBase($business->id, $pack->id)
                ),
            ], 'Pack actualizado exitosamente.');
        } catch (\Throwable $e) {
            DB::rollBack();

            return $this->error('No se pudo actualizar el pack.', 500);
        }
    }

    public function updateMainImage(Request $request, Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $request->validate([
            'main_image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            $basePath = ImagePathHelper::packBase($business->id, $pack->id);

            ImageStorageService::saveMainImage($basePath, $request->file('main_image'));

            return $this->success([
                'id' => $pack->id,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ], 'Imagen principal del pack actualizada exitosamente.');
        } catch (\Throwable $e) {
            return $this->error('No se pudo actualizar la imagen principal del pack.', 500);
        }
    }

    public function destroy(Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $pack->softdeleted = true;
        $pack->save();

        return $this->success(null, 'Pack eliminado correctamente.');
    }

    public function restore(Business $business, Pack $pack)
    {
        if ((int) $pack->business_id !== (int) $business->id) {
            return $this->error('No se encontró el pack asociado a este empresario.', 404);
        }

        $pack->softdeleted = false;
        $pack->save();

        return $this->success(null, 'Pack restaurado correctamente.');
    }
}