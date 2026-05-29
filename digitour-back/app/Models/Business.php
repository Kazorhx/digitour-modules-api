<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Business extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'businesses';

    protected $fillable = [
        'organization_id',
        'responsible_user_id',
        'category_id',
        'status_id',
    ];

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function responsibleUser()
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function category()
    {
        return $this->belongsTo(BusinessCategory::class, 'category_id');
    }

    public function status()
    {
        return $this->belongsTo(Status::class, 'status_id');
    }

    public function webContents()
    {
        return $this->hasMany(WebContent::class, 'business_id');
    }

    public function packs()
    {
        return $this->hasMany(Pack::class, 'business_id');
    }

    public function events()
    {
        return $this->hasMany(Event::class, 'business_id');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'business_id');
    }

    public function discountRedemptionHistories()
    {
        return $this->hasMany(DiscountRedemptionHistory::class, 'business_id');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class, 'business_id');
    }
}