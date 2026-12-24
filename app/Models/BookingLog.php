<?php

namespace App\Models;

use App\Support\TenantActor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'booking_id',
        'event',
        'description',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    // ── Static factory for quick logging ──────────────────────────────────────

    public static function record(int $bookingId, string $event, ?string $description = null, array $metadata = []): self
    {
        $fallback = ($metadata['actor'] ?? null) === 'customer' || in_array($event, ['viewed', 'reviewed'], true) ? 'customer' : 'system';
        $metadata = [...$metadata, ...app(TenantActor::class)->bookingMetadata($fallback)];

        return static::create([
            'booking_id' => $bookingId,
            'event' => $event,
            'description' => $description,
            'metadata' => $metadata,
        ]);
    }

    // ── Human-readable event labels ──────────────────────────────────────────

    public function getEventLabelAttribute(): string
    {
        return match ($this->event) {
            'created' => 'Booking dibuat',
            'payment_pending' => 'Menunggu pembayaran',
            'payment_success' => 'Pembayaran berhasil',
            'payment_failed' => 'Pembayaran gagal',
            'cancelled' => 'Booking dibatalkan',
            'rescheduled' => 'Jadwal diubah',
            'viewed' => 'Booking dilihat',
            'reviewed' => 'Ulasan diberikan',
            default => ucfirst($this->event),
        };
    }

    public function getEventIconAttribute(): string
    {
        return match ($this->event) {
            'created' => 'plus-circle',
            'payment_pending' => 'clock',
            'payment_success' => 'check-circle',
            'payment_failed' => 'x-circle',
            'cancelled' => 'ban',
            'rescheduled' => 'calendar',
            'viewed' => 'eye',
            'reviewed' => 'star',
            default => 'info',
        };
    }

    public function getEventColorAttribute(): string
    {
        return match ($this->event) {
            'created' => 'indigo',
            'payment_pending' => 'amber',
            'payment_success' => 'emerald',
            'payment_failed' => 'red',
            'cancelled' => 'red',
            'rescheduled' => 'blue',
            'viewed' => 'gray',
            'reviewed' => 'amber',
            default => 'gray',
        };
    }
}
