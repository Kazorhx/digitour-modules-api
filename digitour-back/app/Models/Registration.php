<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Registration extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'registrations';

    protected $fillable = [
        'date',
        'attended',
        'business_id',
        'event_id',
        'tourist_id',
        'softdeleted',
    ];

    protected $casts = [
        'id' => 'integer',
        'business_id' => 'integer',
        'event_id' => 'integer',
        'tourist_id' => 'integer',
        'attended' => 'boolean',
        'softdeleted' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function tourist()
    {
        return $this->belongsTo(Tourist::class, 'tourist_id');
    }
}