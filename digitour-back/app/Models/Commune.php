<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Commune extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'communes';

    protected $fillable = [
        'name',
        'province_id',
    ];

    public function province()
    {
        return $this->belongsTo(Province::class, 'province_id');
    }

    public function organizations()
    {
        return $this->hasMany(Organization::class, 'commune_id');
    }

    public function tourists()
    {
        return $this->hasMany(Tourist::class, 'commune_id');
    }
}