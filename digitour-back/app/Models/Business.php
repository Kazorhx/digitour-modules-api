<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Business extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'businesses';

    protected $fillable = [
        //
    ];
}
