<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Pack extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'packs';

    protected $fillable = [
        'name',
        'business_id',
    ];

    protected $casts = [
    'id' => 'integer',
    'business_id' => 'integer',
    'softdeleted' => 'boolean',
    ];

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function webContents()
    {
        return $this->hasMany(WebContent::class, 'pack_id');
    }
}