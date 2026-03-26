<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'roles';

    protected $fillable = [
        //
    ];
}
