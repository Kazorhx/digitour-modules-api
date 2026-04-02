<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Event extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'events';

    protected $fillable = [
        'name',
        'event_datetime',
        'business_id',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function webContents()
    {
        return $this->hasMany(WebContent::class, 'event_id');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class, 'event_id');
    }
}