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
        'event_id',
        'tourist_id',
    ];

    protected $casts = [
    'id' => 'integer',
    'event_id' => 'integer',
    'tourist_id' => 'integer',
    'attended' => 'boolean',
    'softdeleted' => 'boolean',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function tourist()
    {
        return $this->belongsTo(Tourist::class, 'tourist_id');
    }
}