<?php

namespace Minio\Models;

use Illuminate\Database\Eloquent\Model;

class Webhook extends Model
{
    protected $fillable = ['name', 'url', 'secret', 'events', 'is_active', 'last_triggered_at', 'last_status', 'last_error'];

    protected $hidden = ['secret'];

    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'events' => 'array',
            'is_active' => 'boolean',
            'last_triggered_at' => 'datetime',
            'last_status' => 'integer',
        ];
    }

    /** An empty event list means "everything". */
    public function listensTo(string $event): bool
    {
        $events = array_filter((array) $this->events);

        return $this->is_active && ($events === [] || in_array($event, $events, true));
    }
}
