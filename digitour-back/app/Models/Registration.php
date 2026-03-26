<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'registrations';

    protected $fillable = [
        //
    ];
}
