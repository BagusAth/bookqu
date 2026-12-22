<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A person customers can book, separate from a team account (D-032 points 9 and 13). Which active staff
 * the plan allows is decided on read by StaffRoster, in the owner's `position` order.
 *
 * @property int $id
 * @property int $idtenant
 * @property string $name
 * @property string|null $image_path
 * @property bool $is_active
 * @property int $position
 * @property array<int|string, array{start: string, end: string}>|null $working_hours
 */
class Staff extends Model
{
    use BelongsToTenant, HasFactory;

    protected $table = 'staff';

    protected $fillable = ['idtenant', 'name', 'image_path', 'is_active', 'position', 'working_hours'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
            'working_hours' => 'array',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'idtenant');
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_staff', 'idstaff', 'idservice');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'idstaff');
    }
}
