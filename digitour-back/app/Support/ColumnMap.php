<?php

namespace App\Support;

class ColumnMap
{
    public static function map(): array
    {
        return [
            'regions' => [
                'id' => 'ID',
                'name' => 'Nombre',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'provinces' => [
                'id' => 'ID',
                'name' => 'Nombre',
                'region_id' => 'Región',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'communes' => [
                'id' => 'ID',
                'name' => 'Nombre',
                'province_id' => 'Provincia',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'roles' => [
                'id' => 'ID',
                'name' => 'Rol',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'users' => [
                'id' => 'ID',
                'role_id' => 'Rol',
                'name' => 'Nombre',
                'email' => 'Correo',
                'phone' => 'Teléfono',
                'business_status' => 'Estado',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'organizations' => [
                'id' => 'ID',
                'name' => 'Nombre',
                'commune_id' => 'Comuna',
                'responsible_user_id' => 'Responsable',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'business_categories' => [
                'id' => 'ID',
                'name' => 'Categoría',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'statuses' => [
                'id' => 'ID',
                'name' => 'Estado',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'businesses' => [
                'id' => 'ID',
                'organization_id' => 'Organización',
                'responsible_user_id' => 'Responsable',
                'category_id' => 'Categoría',
                'status_id' => 'Estado',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'template_types' => [
                'id' => 'ID',
                'name' => 'Tipo plantilla',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'templates' => [
                'id' => 'ID',
                'template_type_id' => 'Tipo plantilla',
                'name' => 'Nombre plantilla',
                'content' => 'Contenido',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'web_contents' => [
                'id' => 'ID',
                'title' => 'Título',
                'header' => 'Encabezado',
                'text_1' => 'Texto 1',
                'text_2' => 'Texto 2',
                'text_3' => 'Texto 3',
                'services' => 'Servicios',
                'contact_details' => 'Datos contacto',
                'social_media' => 'Redes sociales',
                'promotions' => 'Promociones',
                'slug' => 'Slug',
                'organization_id' => 'Organización',
                'business_id' => 'Negocio',
                'pack_id' => 'Pack',
                'event_id' => 'Evento',
                'template_id' => 'Plantilla',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'packs' => [
                'id' => 'ID',
                'name' => 'Nombre',
                'business_id' => 'Negocio',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'events' => [
                'id' => 'ID',
                'name' => 'Nombre evento',
                'event_datetime' => 'Fecha evento',
                'business_id' => 'Negocio',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'tourists' => [
                'id' => 'ID',
                'nickname' => 'Nickname',
                'phone' => 'Teléfono',
                'code' => 'Código',
                'commune' => 'Comuna',
                'birth_year' => 'Año nacimiento',
                'gender' => 'Género',
                'points' => 'Puntos',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'assignment_types' => [
                'id' => 'ID',
                'name' => 'Tipo asignación',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'assignments' => [
                'id' => 'ID',
                'business_id' => 'Negocio',
                'tourist_id' => 'Turista',
                'referrer_tourist_id' => 'Referidor',
                'assignment_type_id' => 'Tipo asignación',
                'points' => 'Puntos',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
                'business_name' => 'Nombre negocio',
                'movement_type' => 'Tipo de movimiento',
                'tourist_name' => 'Nombre turista',
            ],

            'registrations' => [
                'id' => 'ID',
                'event_id' => 'Evento',
                'tourist_id' => 'Turista',
                'date' => 'Fecha',
                'attended' => 'Asistió',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'discount_redemption_histories' => [
                'id' => 'ID',
                'business_id' => 'Negocio',
                'tourist_id' => 'Turista',
                'points' => 'Puntos',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'item_redemption_histories' => [
                'id' => 'ID',
                'organization_id' => 'Organización',
                'tourist_id' => 'Turista',
                'points' => 'Puntos',
                'created_at' => 'Fecha creación',
                'updated_at' => 'Fecha actualización',
            ],

            'event_registrations' => [
                'tourist_name' => 'Nombre turista',
                'tourist_email' => 'Correo',
                'tourist_phone' => 'Teléfono',
                'tourist_code' => 'Código turista',
            ],

            // aliases futuros para views o joins
            'shared' => [
                'role_name' => 'Rol',
                'user_name' => 'Nombre',
                'responsible_name' => 'Responsable',
                'category_name' => 'Categoría',
                'status_name' => 'Estado',
                'business_name' => 'Negocio',
                'organization_name' => 'Organización',
                'template_type_name' => 'Tipo plantilla',
                'event_name' => 'Evento',
                'pack_name' => 'Pack',
                'tourist_name' => 'Turista',
                'province_name' => 'Provincia',
                'region_name' => 'Región',
                'commune_name' => 'Comuna',
                'source_name' => 'Origen',
                'movement_type' => 'Tipo de movimiento',
                'created_at' => 'Fecha',
                'points' => 'Puntos',
                'active_events' => 'Eventos activos',
                'active_packs' => 'Packs activos',
                'active_promotions' => 'Promociones activas',
            ],
        ];
    }

    public static function translate(string $entity, array $columns): array
    {
        $map = self::map();
        $entityMap = $map[$entity] ?? [];
        $sharedMap = $map['shared'] ?? [];

        return collect($columns)
            ->map(function ($column) use ($entityMap, $sharedMap) {
                return [
                    'key' => $column,
                    'label' => $entityMap[$column]
                        ?? $sharedMap[$column]
                        ?? self::humanize($column),
                ];
            })
            ->values()
            ->toArray();
    }

    protected static function humanize(string $value): string
    {
        return ucfirst(str_replace('_', ' ', $value));
    }
}