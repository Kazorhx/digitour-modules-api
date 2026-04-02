<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class DiscountRedemptionHistory extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'discount_redemption_histories';

    protected $fillable = [
        'points',
        'business_id',
        'tourist_id',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function tourist()
    {
        return $this->belongsTo(Tourist::class, 'tourist_id');
    }
}