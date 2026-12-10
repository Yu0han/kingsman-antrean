<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Branch extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'queue_enabled' => 'boolean',
            'booking_enabled' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function barbers(): HasMany
    {
        return $this->hasMany(Barber::class)->orderBy('sort')->orderBy('name');
    }

    public function activeBarbers(): HasMany
    {
        return $this->barbers()->where('is_active', true);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** Jam buka & tutup untuk tanggal tertentu. */
    public function hoursFor(CarbonInterface $date): array
    {
        $weekend = $date->isWeekend();
        $open = $weekend ? $this->weekend_open : $this->weekday_open;
        $close = $weekend ? $this->weekend_close : $this->weekday_close;

        return [
            Carbon::parse($date->toDateString().' '.$open),
            Carbon::parse($date->toDateString().' '.$close),
        ];
    }

    public function isOpenNow(): bool
    {
        [$open, $close] = $this->hoursFor(now());

        return now()->between($open, $close);
    }
}
