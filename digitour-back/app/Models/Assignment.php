<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Assignment extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'assignments';

    protected $fillable = [
        'points',
        'source_amount',
        'business_id',
        'tourist_id',
        'referrer_tourist_id',
        'assignment_type_id',
    ];

        protected $casts = [
        'id' => 'integer',
        'points' => 'integer',
        'source_amount' => 'integer',
        'business_id' => 'integer',
        'tourist_id' => 'integer',
        'referrer_tourist_id' => 'integer',
        'assignment_type_id' => 'integer',
        'softdeleted' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function tourist()
    {
        return $this->belongsTo(Tourist::class, 'tourist_id');
    }

    public function referrerTourist()
    {
        return $this->belongsTo(Tourist::class, 'referrer_tourist_id');
    }

    public function assignmentType()
    {
        return $this->belongsTo(AssignmentType::class, 'assignment_type_id');
    }
}