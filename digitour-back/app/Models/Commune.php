<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Commune extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'communes';

    protected $fillable = [
        //
    ];
}
