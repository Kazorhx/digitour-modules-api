<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tourist extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'tourists';

    protected $fillable = [
        //
    ];
}
