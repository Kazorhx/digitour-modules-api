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
        'reward_points',
        'capacity',
        'business_id',
    ];

    protected $casts = [
    'id' => 'integer',
    'reward_points' => 'integer',
    'capacity' => 'integer',
    'business_id' => 'integer',
    'softdeleted' => 'boolean',
    'event_datetime' => 'datetime',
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

    public function getEventDatetimeAttribute($value)
    {
        return \Carbon\Carbon::parse($value)
            ->timezone('America/Santiago')
            ->format('d/m/Y H:i:s');
    }
}