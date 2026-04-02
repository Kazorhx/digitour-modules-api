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

    protected $hidden = [
        'password',
    ];

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id');
    }
}