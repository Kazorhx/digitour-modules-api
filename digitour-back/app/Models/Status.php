<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Status extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'statuses';

    protected $fillable = [
        'name',
    ];

    public function businesses()
    {
        return $this->hasMany(Business::class, 'status_id');
    }
}