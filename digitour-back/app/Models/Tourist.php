<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use App\Traits\ChileTimezone;

class Tourist extends Authenticatable
{
    use HasApiTokens, ChileTimezone;
    protected $connection = 'digitour_db';

    protected $table = 'tourists';

    protected $fillable = [
        'nickname',
        'phone',
        'code',
        'commune',
        'birth_year',
        'gender',
        'points',
    ];
}