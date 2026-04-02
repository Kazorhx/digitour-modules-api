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
        'business_id',
        'tourist_id',
        'referrer_tourist_id',
        'assignment_type_id',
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