<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'assignments';

    protected $fillable = [
        //
    ];
}
