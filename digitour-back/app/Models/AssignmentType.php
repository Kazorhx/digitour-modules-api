<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class AssignmentType extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'assignment_types';

    protected $fillable = [
        'name',
    ];

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'assignment_type_id');
    }
}