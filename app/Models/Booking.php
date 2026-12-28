<?php

namespace App\Models;

use App\Domain\Booking\BookingPricing;
use App\Domain\Booking\BookingRules;
use App\Domain\Booking\BookingSeats;
use App\Domain\Customer\CustomerDirectory;
use App\Rules\PhoneNumber;
use App\Support\Rupiah;
use App\Support\TenantContext;
use App\Traits\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class Booking extends Model
{
    use BelongsToTenant, HasFactory;

    protected $hidden = ['cancellation_token', 'reschedule_token'];

    protected $fillable = [
        'idtenant',
        'idlayanan',
        'idschedule',
        'idstaff',
        'namapelanggan',
        'nomorhp',
        'email',
        'tanggalbooking',
        'jam',
        'peserta',
        'status',
        'idpayment',
        'series_id',
        'catatan',
        // Management tokens
        'booking_code',
        'cancellation_token',
        'reschedule_token',
        // Reschedule history
        'rescheduled_from_date',
        'rescheduled_from_time',
        'rescheduled_from_schedule',
    ];

    protected function casts(): array
    {
        return [
            'tanggalbooking' => 'date',
            'customer_access_version' => 'integer',
            'peserta' => 'integer',
            'rescheduled_from_date' => 'date',
        ];
    }

    /**
     * Stored the way accounts store it, `0812…`, so one person stays one customer however the number is typed (BQ-211).
     *
     * @return Attribute<?string, ?string>
     */
    protected function nomorhp(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => PhoneNumber::stored($value));
    }

    protected static function booted(): void
    {
        // Seats follow the booking so the seat index guards every writer (ADR-0017 decision 2).
        static::created(fn (Booking $booking) => BookingSeats::place($booking));
        static::updated(fn (Booking $booking) => BookingSeats::sync($booking));

        // So does its customer row (ADR-0026).
        static::creating(fn (Booking $booking) => CustomerDirectory::assign($booking));
        static::created(function (Booking $booking): void {
            if ($booking->idcustomer === null) {
                CustomerDirectory::link($booking);
            }
        });
        static::updated(function (Booking $booking): void {
            if ($booking->wasChanged(['email', 'nomorhp', 'namapelanggan'])) {
                CustomerDirectory::link($booking);
            }
        });
    }

    // ── Relationships ──────────────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'idtenant');
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'idcustomer');
    }

    public function layanan(): BelongsTo
    {
        return $this->belongsTo(Service::class, 'idlayanan');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class, 'idschedule');
    }

    /** The person who serves this booking (D-032 point 9); null when the service needs none. */
    public function staff(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'idstaff');
    }

    /** The person who serves this booking, or null when the business has no staff for the service. */
    public function staffName(): ?string
    {
        return $this->staff instanceof Staff ? $this->staff->name : null;
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'idpayment');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(BookingLog::class, 'booking_id')->orderBy('created_at', 'asc');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class, 'booking_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class, 'idbooking');
    }

    public function hasReview(): bool
    {
        return $this->review !== null;
    }

    // ── Token Generation ──────────────────────────────────────────────────────

    /**
     * Generate a unique human-readable booking code: BKQ-20260618-ABCD1234
     */
    public static function generateBookingCode(): string
    {
        $date = now()->format('Ymd');
        $suffix = strtoupper(Str::random(8));
        $code = "BKQ-{$date}-{$suffix}";

        // Ensure uniqueness (retry if collision)
        while (static::where('booking_code', $code)->exists()) {
            $suffix = strtoupper(Str::random(8));
            $code = "BKQ-{$date}-{$suffix}";
        }

        return $code;
    }

    /**
     * Generate a cryptographically secure 64-char token.
     */
    public static function generateSecureToken(): string
    {
        return Str::random(64);
    }

    /** Assign only the public reference; credentials belong to CustomerAccess. */
    public function assignBookingCode(): void
    {
        if (! $this->booking_code) {
            $this->update(['booking_code' => static::generateBookingCode()]);
        }
    }

    /**
     * Cek apakah booking ini merupakan bagian dari transaksi multi-slot (> 1 slot).
     */
    public function isMultiSlot(): bool
    {
        return ! empty($this->idpayment) && app(TenantContext::class)->run((int) $this->idtenant,
            fn (): bool => static::where('idpayment', $this->idpayment)->count() > 1);
    }

    /**
     * Every booking of the same payment with its slot, earliest first; a booking without a payment stands alone.
     *
     * @return Collection<int, Booking>
     */
    public function paymentGroup(): Collection
    {
        return app(TenantContext::class)->run((int) $this->idtenant, fn (): Collection => self::query()
            ->where('idtenant', $this->idtenant)
            ->when(
                empty($this->idpayment),
                fn ($query) => $query->whereKey($this->id),
                fn ($query) => $query->where('idpayment', $this->idpayment),
            )
            ->with('schedule')->orderBy('tanggalbooking')->orderBy('jam')->orderBy('id')->get()->toBase());
    }

    /**
     * Direct cancellation from the management page is retired.
     */
    public function canBeCancelled(): bool
    {
        return false;
    }

    /**
     * Check if this booking can be rescheduled.
     */
    public function canBeRescheduled(): bool
    {
        return BookingRules::canReschedule($this);
    }

    /**
     * Hours remaining until the booking time.
     */
    public function hoursUntilBooking(): float
    {
        $bookingDateTime = Carbon::parse($this->tanggalbooking->toDateString().' '.$this->jam);

        return max(0, now()->diffInHours($bookingDateTime, false));
    }

    /**
     * Formatted price label for an individual slot.
     */
    public function getPriceLabelAttribute(): string
    {
        // FR-BOOKING-023: the frozen amount; bookings placed before the breakdown keep the old label
        $amount = app(TenantContext::class)->run((int) $this->idtenant, fn (): float => BookingPricing::frozenSlotAmount(
            $this->payment instanceof Payment ? $this->payment : null, (int) $this->idschedule,
        ) ?? (float) ($this->schedule?->harga_override ?? $this->layanan?->harga ?? 0));

        return Rupiah::format($amount);
    }

    /**
     * Scope query to bookings that actively occupy a schedule slot.
     */
    public function scopeOccupiesSlot($query, string $prefix = '')
    {
        return BookingRules::applyOccupiesSlotCondition($query, $prefix);
    }
}
