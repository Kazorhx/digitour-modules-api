<?php

return [
    'categories' => [
        'bronce' => [
            'label' => 'Bronce',
            'min' => (int) env('RANK_BRONCE_MIN', 1),
            'max' => (int) env('RANK_BRONCE_MAX', 99),
        ],

        'plata' => [
            'label' => 'Plata',
            'min' => (int) env('RANK_PLATA_MIN', 100),
            'max' => (int) env('RANK_PLATA_MAX', 499),
        ],

        'oro' => [
            'label' => 'Oro',
            'min' => (int) env('RANK_ORO_MIN', 500),
            'max' => (int) env('RANK_ORO_MAX', 999),
        ],

        'esmeralda' => [
            'label' => 'Esmeralda',
            'min' => (int) env('RANK_ESMERALDA_MIN', 1000),
            'max' => (int) env('RANK_ESMERALDA_MAX', 4999),
        ],

        'diamante' => [
            'label' => 'Diamante',
            'min' => (int) env('RANK_DIAMANTE_MIN', 5000),
            'max' => env('RANK_DIAMANTE_MAX') !== null && env('RANK_DIAMANTE_MAX') !== ''
                ? (int) env('RANK_DIAMANTE_MAX')
                : null,
        ],
    ],
];