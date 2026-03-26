<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'events';

    protected $fillable = [
        //
    ];
}
