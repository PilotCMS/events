<?php

namespace Pilot\Events\Models;

use Illuminate\Database\Eloquent\Model;

class Feed extends Model
{
    protected $table = 'pilot_event_feeds';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['calendars' => 'array', 'last_synced_at' => 'immutable_datetime'];
    }
}
