<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Region extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'regions';

    protected $fillable = [
        'name',
    ];

    public function provinces()
    {
        return $this->hasMany(Province::class, 'region_id');
    }
}