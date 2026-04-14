<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Role extends Model
{
    use ChileTimezone;
    
    protected $connection = 'digitour_db';

    protected $table = 'roles';

    protected $fillable = [
        'name',
    ];

    protected $casts = [
    'id' => 'integer',
    'softdeleted' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class, 'role_id');
    }
}