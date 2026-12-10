<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    public const TYPE_ONLINE = 'online';
    public const TYPE_WALKIN = 'walkin';
    public const TYPE_BOOKING = 'booking';

    public const PREFIX = [
        self::TYPE_ONLINE => 'P',
        self::TYPE_WALKIN => 'W',
        self::TYPE_BOOKING => 'B',
    ];

    /** Status yang masih "hidup" (menunggu dilayani). */
    public const ACTIVE = ['waiting', 'called'];

    /** Status booking yang mengunci slot jam. */
    public const HOLDS_SLOT = ['pending_payment', 'waiting', 'called', 'serving', 'done'];

    public const STATUS_LABEL = [
        'pending_payment' => 'Menunggu pembayaran',
        'waiting' => 'Menunggu',
        'called' => 'Dipanggil',
        'serving' => 'Sedang dilayani',
        'done' => 'Selesai',
        'skipped' => 'Dilewati',
        'cancelled' => 'Dibatalkan',
        'no_show' => 'Tidak datang',
        'expired' => 'Kedaluwarsa',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'queue_date' => 'date',
            'scheduled_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'notified_near_at' => 'datetime',
            'wa_opt_in' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'code';
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function barber(): BelongsTo
    {
        return $this->belongsTo(Barber::class);
    }

    public function servedBy(): BelongsTo
    {
        return $this->belongsTo(Barber::class, 'served_by_id');
    }

    public function scopeToday(Builder $q): Builder
    {
        return $q->whereDate('queue_date', today());
    }

    public function isBooking(): bool
    {
        return $this->type === self::TYPE_BOOKING;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? $this->status;
    }

    public function barberLabel(): string
    {
        return $this->barber?->name ?? 'Siapa saja (tercepat)';
    }

    public function remainingToPay(): int
    {
        return max(0, ($this->final_price ?? $this->price) - $this->amount_paid);
    }

    /** Pembayaran penuh boleh ganti jadwal 1x, paling lambat N jam sebelum jadwal. */
    public function canReschedule(): bool
    {
        return $this->isBooking()
            && $this->payment_option === 'full'
            && $this->payment_status === 'paid'
            && $this->status === 'waiting'
            && $this->reschedule_count < 1
            && $this->scheduled_at
            && now()->lt($this->scheduled_at->copy()->subHours($this->branch->reschedule_min_hours));
    }

    public function maskedPhone(): string
    {
        $p = $this->customer_phone ?? '';
        if (strlen($p) < 7) {
            return $p;
        }

        return substr($p, 0, 5).str_repeat('*', strlen($p) - 8).substr($p, -3);
    }
}
