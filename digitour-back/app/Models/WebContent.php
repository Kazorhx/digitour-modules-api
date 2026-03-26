<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebContent extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'web_contents';

    protected $fillable = [
        //
    ];
}
