<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Organization extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'organizations';

    protected $fillable = [
        //
    ];
}
