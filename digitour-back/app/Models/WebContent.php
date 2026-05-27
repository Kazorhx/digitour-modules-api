<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Traits\ChileTimezone;

class WebContent extends Model
{
    use ChileTimezone;

    protected $connection = 'digitour_db';

    protected $table = 'web_contents';

    protected $fillable = [
        'title',
        'header',
        'text_1',
        'text_2',
        'text_3',
        'services',
        'contact_details',
        'social_media',
        'promotions',
        'display_config',
        'organizers',
        'slug',
        'organization_id',
        'business_id',
        'pack_id',
        'event_id',
        'template_id',
    ];

    protected $casts = [
        'display_config' => 'array',
        'organizers' => 'array',
        'services' => 'array',
        'promotions' => 'array',
    ];

    protected static function booted(): void
    {
        static::saving(function (WebContent $webContent) {
            if (! $webContent->business_id) {
                return;
            }

            $organizationId = Business::query()
                ->where('id', $webContent->business_id)
                ->value('organization_id');

            if (! $organizationId) {
                return;
            }

            $webContent->organization_id = $organizationId;
        });
    }

    public function organization()
    {
        return $this->belongsTo(Organization::class, 'organization_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function pack()
    {
        return $this->belongsTo(Pack::class, 'pack_id');
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function template()
    {
        return $this->belongsTo(Template::class, 'template_id');
    }
}