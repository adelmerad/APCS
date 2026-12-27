<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Config extends Model
{
    protected $guarded = [];

    /**
     * The saved capacity settings, or the defaults if no admin has set them yet.
     */
    public static function current(): self
    {
        return static::first() ?? new static([
            'capacity' => config('services.terminal.capacity'),
            'late_capacity' => config('services.terminal.late_capacity'),
        ]);
    }
}
