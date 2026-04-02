<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class Template extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'templates';

    protected $fillable = [
        'name',
        'content',
        'template_type_id',
    ];

    public function templateType()
    {
        return $this->belongsTo(TemplateType::class, 'template_type_id');
    }

    public function webContents()
    {
        return $this->hasMany(WebContent::class, 'template_id');
    }
}