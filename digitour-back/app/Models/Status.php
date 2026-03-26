<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Status extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'statuses';

    protected $fillable = [
        //
    ];
}
