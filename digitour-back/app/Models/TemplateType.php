<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class TemplateType extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'template_types';

    protected $fillable = [
        'name',
    ];

    public function templates()
    {
        return $this->hasMany(Template::class, 'template_type_id');
    }
}