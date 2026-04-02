<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Organization extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'organizations';

    protected $fillable = [
        'name',
        'commune_id',
        'responsible_user_id',
    ];

    public function commune()
    {
        return $this->belongsTo(Commune::class, 'commune_id');
    }

    public function responsibleUser()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function businesses()
    {
        return $this->hasMany(Business::class, 'organization_id');
    }

    public function webContents()
    {
        return $this->hasMany(WebContent::class, 'organization_id');
    }

    public function itemRedemptionHistories()
    {
        return $this->hasMany(ItemRedemptionHistory::class, 'organization_id');
    }
}