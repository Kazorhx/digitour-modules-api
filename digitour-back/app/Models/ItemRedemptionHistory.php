<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class ItemRedemptionHistory extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'item_redemption_histories';

    protected $fillable = [
        'points',
        'organization_id',
        'tourist_id',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function tourist()
    {
        return $this->belongsTo(Tourist::class, 'tourist_id');
    }
}