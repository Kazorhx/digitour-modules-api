<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class User extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'users';

    protected $fillable = [
        //
    ];
}
