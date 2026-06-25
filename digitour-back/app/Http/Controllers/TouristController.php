<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTouristRequest;
use App\Http\Requests\UpdateTouristRequest;
use App\Models\Tourist;
use App\Models\Assignment;
use App\Models\Registration;
use App\Models\Business;
use App\Models\TouristRanking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\TouristPointMovementService;
use App\Services\ImageStorageService;
use App\Support\ImagePathHelper;
use App\Support\TouristRankingHelper;

class TouristController extends BaseApiController
{
    public function index()
    {
        $tourists = Tourist::query()
            ->where('softdeleted', false)
            ->orderByDesc('created_at')
            ->get();

        return $this->success(
            $tourists,
            'Listado de turistas');
    }

    public function store(StoreTouristRequest $request)
    {
        return $this->success(null, 'Tourist created successfully.', 201);
    }

    public function show(Tourist $tourist)
    {
        return $this->success($tourist, 'Tourist retrieved successfully.');
    }

    public function update(UpdateTouristRequest $request, Tourist $tourist)
    {
        $validated = $request->validated();

        $tourist = DB::transaction(function () use ($validated, $tourist) {
            $tourist->update($validated);

            $tourist->refresh();

            if ($this->touristProfileIsComplete($tourist)) {
                $assignmentTypeId = 3;

                $alreadyAssigned = Assignment::where('tourist_id', $tourist->id)
                    ->where('assignment_type_id', $assignmentTypeId)
                    ->exists();

                if (! $alreadyAssigned) {
                    $points = (int) config('points.profile_completed');

                    $tourist->increment('points', $points);

                    Assignment::create([
                        'business_id' => null,
                        'tourist_id' => $tourist->id,
                        'assignment_type_id' => $assignmentTypeId,
                        'points' => $points,
                    ]);
                }
            }

            return $tourist->refresh();
        });

        return $this->success(
            $tourist,
            'Perfil actualizado exitosamente.'
        );
    }

    public function destroy(Tourist $tourist)
    {
        return $this->success(null, 'Tourist deleted successfully.');
    }

    public function pointMovements(Tourist $tourist, TouristPointMovementService $service) 
    {
        return $this->success(
            $service->getMovements($tourist),
            'Movimientos de puntos cargados exitosamente.'
        );
    }

    // Muestra solo eventos inscritos activos, no eliminados y vigentes durante todo el día del evento.
    // Si el evento ya pasó de día, no se muestra aunque siga existiendo en BD.
    public function registeredEventCards(Tourist $tourist)
    {
        if ($tourist->softdeleted) {
            return $this->error('Turista no encontrado.', 404);
        }

        $registrations = Registration::query()
            ->with([
                'event.webContents' => function ($query) {
                    $query->select('id', 'event_id', 'title', 'header', 'text_1', 'text_2', 'text_3', 'slug')
                        ->where('softdeleted', false);
                },
            ])
            ->where('tourist_id', $tourist->id)
            ->where('softdeleted', false)
            ->whereHas('event', function ($query) {
                $query->where('softdeleted', false)
                    ->whereDate('event_datetime', '>=', now('America/Santiago')->toDateString());
            })
            ->orderByDesc('id')
            ->get();

        $events = $registrations->map(function ($registration) {
            $event = $registration->event;

            if (! $event) {
                return null;
            }

            $content = $event->webContents->first();
            $basePath = ImagePathHelper::eventBase($event->business_id, $event->id);

            return [
                'id' => (int) $event->id,
                'business_id' => (int) $event->business_id,
                'title' => $content?->title ?? $event->name,
                'description' => $content?->text_1 ?? $content?->header,
                'event_datetime' => $event->event_datetime,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
            ];
        })->filter()->values();

        return $this->success(
            $events,
            'Eventos inscritos cargados exitosamente.'
        );
    }

    public function searchByCode(Tourist $tourist)
    {
        if ($tourist->softdeleted) {
            return $this->error('No se encontró un turista con ese código.', 404);
        }

        return $this->success([
            'id' => (int) $tourist->id,
            'nickname' => $tourist->nickname,
            'email' => $tourist->email,
            'phone' => $tourist->phone,
            'code' => $tourist->code,
            'points' => (int) $tourist->points,
        ], 'Turista encontrado exitosamente.');
    }

    // Muestra eventos donde el turista está inscrito dentro de un negocio específico.
    // Pensado para la interfaz de lectura QR / asignación de puntos por asistencia.
    public function businessRegisteredEventCards(Business $business, Tourist $tourist)
    {
        if ((bool) $business->softdeleted === true) {
            return $this->error('Negocio no encontrado.', 404);
        }

        if ((bool) $tourist->softdeleted === true) {
            return $this->error('Turista no encontrado.', 404);
        }

        $activeThreshold = now('America/Santiago')
            ->subDay()
            ->startOfDay()
            ->format('Y-m-d H:i:s');

        $registrations = Registration::query()
            ->with([
                'event.webContents:id,business_id,event_id,title,header,text_1,text_2,text_3,slug',
            ])
            ->where('business_id', $business->id)
            ->where('tourist_id', $tourist->id)
            ->where('softdeleted', false)
            ->where('attended', false)
            ->whereHas('event', function ($query) use ($business, $activeThreshold) {
                $query->where('business_id', $business->id)
                    ->where('softdeleted', false)
                    ->where('event_datetime', '>=', $activeThreshold);
            })
            ->orderByDesc('id')
            ->get();

        $events = $registrations->map(function ($registration) {
            $event = $registration->event;

            if (! $event) {
                return null;
            }

            $content = $event->webContents->first();
            $basePath = ImagePathHelper::eventBase($event->business_id, $event->id);

            return [
                'registration_id' => (int) $registration->id,
                'business_id' => (int) $event->business_id,
                'event_id' => (int) $event->id,
                'title' => $content?->title ?? $event->name,
                'description' => $content?->text_1 ?? $content?->header,
                'event_datetime' => $event->event_datetime,
                'main_image_url' => ImageStorageService::getMainImageUrl($basePath),
                'attended' => (bool) $registration->attended,
            ];
        })->filter()->values();

        return $this->success(
            $events,
            'Eventos inscritos del turista cargados exitosamente.'
        );
    }

    public function showTouristRank(Tourist $tourist)
    {
        if ($tourist->softdeleted) {
            return $this->error('Turista no encontrado.', 404);
        }

        $touristRanking = TouristRanking::query()
            ->where('tourist_id', $tourist->id)
            ->first();

        if (! $touristRanking) {
            return $this->error('Ranking del turista no encontrado.', 404);
        }

        $rankingPoints = (int) $touristRanking->ranking_points;
        $rank = TouristRankingHelper::getRank($rankingPoints);

        return $this->success(
            [
                'tourist_id' => (int) $touristRanking->tourist_id,
                'tourist_nickname' => $touristRanking->tourist_nickname,
                'tourist_code' => $touristRanking->tourist_code,
                'ranking_points' => $rankingPoints,
                'rank' => $rank,
                'rank_label' => TouristRankingHelper::getRankLabel($rank),
            ],
            'Rango del turista cargado exitosamente.'
        );
    }

    public function searchTouristRankByNickname(Request $request)
    {
        $nickname = trim((string) $request->query('nickname', ''));

        if ($nickname === '') {
            return $this->error('El nickname es obligatorio.', 422);
        }

        $touristRanking = TouristRanking::query()
            ->whereRaw('LOWER(tourist_nickname) = ?', [mb_strtolower($nickname)])
            ->first();

        if (! $touristRanking) {
            return $this->error('No se encontró un turista con ese nickname.', 404);
        }

        $rankingPoints = (int) $touristRanking->ranking_points;
        $rank = TouristRankingHelper::getRank($rankingPoints);

        $position = null;

        if ($rank !== null) {
            $position = TouristRankingHelper::formatPosition(
                TouristRankingHelper::getPositionWithinRank($touristRanking, $rank)
            );
        }

        return $this->success(
            [
                'position' => $position,
                'tourist_nickname' => $touristRanking->tourist_nickname,
                'ranking_points' => $rankingPoints,
                'rank' => $rank,
                'rank_label' => TouristRankingHelper::getRankLabel($rank),
            ],
            'Rango del turista encontrado exitosamente.'
        );
    }

    public function getTouristRankingsByRank()
    {
        $rankings = collect(TouristRankingHelper::categoriesFromHighestToLowest())
            ->map(function (string $rank) {
                $query = TouristRanking::query();

                TouristRankingHelper::applyRankRange($query, $rank);

                $tourists = $query
                    ->orderByDesc('ranking_points')
                    ->orderBy('tourist_id')
                    ->limit(30)
                    ->get();

                return [
                    'rank' => $rank,
                    'rank_label' => TouristRankingHelper::getRankLabel($rank),
                    'tourists' => $tourists->map(function (TouristRanking $touristRanking, int $index) {
                        return [
                            'position' => TouristRankingHelper::formatPosition($index + 1),
                            'tourist_nickname' => $touristRanking->tourist_nickname,
                            'ranking_points' => (int) $touristRanking->ranking_points,
                        ];
                    })->values(),
                ];
            })
            ->values();

        return $this->success(
            $rankings,
            'Ranking de turistas por rango cargado exitosamente.'
        );
    }

    //Determina si el perfil del turista está completamente llenado
    //Se utiliza para validar si corresponde asignar puntos por completar perfil
    private function touristProfileIsComplete(Tourist $tourist): bool
    {
        return filled($tourist->nickname)
            && filled($tourist->phone)
            && filled($tourist->email)
            && filled($tourist->commune)
            && filled($tourist->birth_year)
            && filled($tourist->gender);
    }
}
