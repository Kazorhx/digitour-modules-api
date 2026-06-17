<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TouristRanking extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'v_tourist_rankings';

    protected $primaryKey = 'tourist_id';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'tourist_id' => 'integer',
        'ranking_points' => 'integer',
    ];
}