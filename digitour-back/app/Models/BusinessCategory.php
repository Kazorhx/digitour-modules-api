<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessCategory extends Model
{
    protected $connection = 'digitour_db';

    protected $table = 'business_categories';

    protected $fillable = [
        //
    ];
}
