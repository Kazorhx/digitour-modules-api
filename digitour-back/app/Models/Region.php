<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'regions';

    protected $fillable = [
        'name',
        'softdeleted',
    ];
}