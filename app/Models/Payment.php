<?php

namespace App\Models;

use App\Domain\Payment\PaymentRules;
use App\Rules\PhoneNumber;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property array<string, mixed>|null $price_breakdown frozen price breakdown of a booking group (BQ-148)
 */
class Payment extends Model
{
    use BelongsToTenant, HasFactory;

    /** The fees belong to the owner's balance and never travel with a serialized payment. */
    protected $hidden = ['manage_token', 'provider_fee', 'platform_fee', 'net_amount'];

    protected $fillable = [
        'idtenant',
        'idplan',
        'tipe',
        'jumlah',
        'status',
        'metode',
        'provider',
        'external_id',
        'order_id',
        'manage_token',
        'snap_token',
        'payment_url',
        'expired_at',
        'provider_check_at',
        'nama_pembayar',
        'email_pembayar',
        'hp_pembayar',
        'catatan',
        'price_breakdown',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'price_breakdown' => 'array',
            'expired_at' => 'datetime',
            'provider_check_at' => 'datetime',
            'balance_credited_at' => 'datetime',
            'customer_access_version' => 'integer',
            'provider_fee' => 'integer',
            'platform_fee' => 'integer',
            'net_amount' => 'decimal:2',
        ];
    }

    /**
     * Stored the way accounts store it, `0812…` (BQ-211).
     *
     * @return Attribute<?string, ?string>
     */
    protected function hpPembayar(): Attribute
    {
        return Attribute::set(fn (?string $value): ?string => PhoneNumber::stored($value));
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'idtenant');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'idplan');
    }

    /**
     * Relasi utama 1 Payment -> Banyak Booking (Multi-Slot Support).
     *
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'idpayment');
    }

    /**
     * Cek apakah pembayaran sudah kedaluwarsa.
     */
    public function isExpired(): bool
    {
        return PaymentRules::isExpired($this);
    }

    /**
     * Cek apakah pembayaran masih bisa diproses.
     */
    public function isPending(): bool
    {
        return PaymentRules::canProcess($this);
    }
}
