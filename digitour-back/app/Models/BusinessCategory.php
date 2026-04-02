<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class BusinessCategory extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'business_categories';

    protected $fillable = [
        'name',
    ];

    public function businesses()
    {
        return $this->hasMany(Business::class, 'category_id');
    }
}