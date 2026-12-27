<?php

namespace App\Models;

use App\Domain\Booking\BookingMode;
use App\Support\ServiceArtwork;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * @property BookingMode|null $booking_mode null: older than the choice, sold as shared until the owner chooses (BQ-194)
 * @property int|null $max_people information for customers; never affects price or availability
 */
class Service extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'idtenant',
        'namalayanan',
        'harga',
        'durasi',
        'deskripsi',
        'is_active',
        'is_popular',
        'image_url',
        'kapasitas',
        'booking_mode',
        'max_people',
        'satuan_harga',
        'satuan_durasi',
        'idcategory',
        'auto_open_slots',
    ];

    protected function casts(): array
    {
        return [
            'harga' => 'decimal:2',
            'is_active' => 'boolean',
            'is_popular' => 'boolean',
            'auto_open_slots' => 'boolean',
            'kapasitas' => 'integer',
            'booking_mode' => BookingMode::class,
            'max_people' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'idtenant');
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'idcategory');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'idlayanan');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class, 'idlayanan');
    }

    /** Units this service uses (FR-UNIT-002). */
    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class, 'service_unit', 'idservice', 'idunit');
    }

    /** People who do this service (D-032 point 9). */
    public function staff(): BelongsToMany
    {
        return $this->belongsToMany(Staff::class, 'service_staff', 'idservice', 'idstaff');
    }

    public function additionalItems(): BelongsToMany
    {
        return $this->belongsToMany(AdditionalItem::class, 'additional_item_service', 'idservice', 'idadditional_item')->withTimestamps();
    }

    /**
     * Withdrawn staff resources no longer gate a service (BQ-157). An inactive unit only stops
     * counting as a conflict (ADR-0017), so it does not make the service unbookable.
     */
    public function hasActiveFulfillment(): bool
    {
        return true;
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        if (empty($this->image_url)) {
            return null;
        }
        if (str_starts_with($this->image_url, 'http://') || str_starts_with($this->image_url, 'https://') || str_starts_with($this->image_url, '/')) {
            return $this->image_url;
        }

        return Storage::url($this->image_url);
    }

    /** The uploaded photo, or the illustration that fits the service name. Never empty. */
    public function getPictureUrlAttribute(): string
    {
        return $this->cover_image_url ?? ServiceArtwork::urlFor($this->namalayanan);
    }
}
