<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use App\Traits\ChileTimezone;

class Tourist extends Authenticatable
{
    use HasApiTokens, ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'tourists';

    protected $fillable = [
        'nickname',
        'phone',
        'email',
        'password',
        'code',
        'birth_year',
        'commune_id',
        'gender',
        'points',
    ];

    protected $casts = [
    'id' => 'integer',
    'points' => 'integer',
    'softdeleted' => 'boolean',
    ];
    
    protected $hidden = [
        'password',
    ];

    public function registrations()
    {
        return $this->hasMany(Registration::class, 'tourist_id');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'tourist_id');
    }

    public function referredAssignments()
    {
        return $this->hasMany(Assignment::class, 'referrer_tourist_id');
    }

    public function discountRedemptionHistories()
    {
        return $this->hasMany(DiscountRedemptionHistory::class, 'tourist_id');
    }

    public function itemRedemptionHistories()
    {
        return $this->hasMany(ItemRedemptionHistory::class, 'tourist_id');
    }

    public function commune()
    {
        return $this->belongsTo(Commune::class, 'commune_id');
    }
}