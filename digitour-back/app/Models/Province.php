<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Province extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'provinces';

    protected $fillable = [
        'name',
        'region_id',
    ];

    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id');
    }

    public function communes()
    {
        return $this->hasMany(Commune::class, 'province_id');
    }
}