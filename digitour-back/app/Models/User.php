<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use App\Traits\ChileTimezone;

class User extends Authenticatable
{
    use HasApiTokens, ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'users';

    protected $fillable = [
        'role_id',
        'name',
        'email',
        'phone',
        'password',
    ];

    protected $casts = [
    'id' => 'integer',
    'role_id' => 'integer',
    'softdeleted' => 'boolean',
    ];

    protected $hidden = [
        'password',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function organizations()
    {
        return $this->hasMany(Organization::class, 'responsible_user_id');
    }

    public function businesses()
    {
        return $this->hasMany(Business::class, 'responsible_user_id');
    }

    public function business()
    {
        return $this->hasOne(Business::class, 'responsible_user_id');
    }
}