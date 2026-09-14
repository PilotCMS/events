<?php

namespace Pilot\Events\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $table = 'pilot_events';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'all_day' => 'boolean',
            'featured' => 'boolean',
            'locally_edited' => 'boolean',
            'calendars' => 'array',
            'source_payload' => 'array',
        ];
    }
}
