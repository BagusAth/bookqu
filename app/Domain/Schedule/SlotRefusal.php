<?php

declare(strict_types=1);

namespace App\Domain\Schedule;

/**
 * Why a schedule slot cannot be claimed (ADR-0005). The same reasons drive the
 * advisory availability status shown to customers and owners.
 */
enum SlotRefusal: string
{
    case NotFound = 'not-found';
    case ForeignTenant = 'foreign-tenant';
    case ForeignService = 'foreign-service';
    case WrongDate = 'wrong-date';
    case NotOpen = 'not-open';
    case DateClosed = 'date-closed';
    case Past = 'past';
    case BookingPolicy = 'booking-policy';
    case ServiceUnavailable = 'service-unavailable';
    case Occupied = 'occupied';
    case NotEnoughRoom = 'not-enough-room';
    case UnitBusy = 'unit-busy';
    case StaffBusy = 'staff-busy';
    case InconsistentGroup = 'inconsistent-group';

    /**
     * Advisory status for listings: AVAILABLE, BOOKED, BLOCKED or UNAVAILABLE.
     */
    public function availabilityStatus(): string
    {
        return match ($this) {
            self::DateClosed => AvailabilityRules::STATUS_BLOCKED,
            self::Occupied, self::NotEnoughRoom, self::UnitBusy, self::InconsistentGroup => AvailabilityRules::STATUS_BOOKED,
            default => AvailabilityRules::STATUS_UNAVAILABLE,
        };
    }

    /**
     * The same reason in a few words for the owner, who sees it on the slot itself.
     */
    public function ownerLabel(): string
    {
        return match ($this) {
            self::NotOpen => 'Ditutup',
            self::DateClosed => 'Hari tutup',
            self::Past => 'Sudah lewat',
            self::ServiceUnavailable => 'Layanan tidak aktif',
            self::Occupied => 'Sudah terisi',
            self::NotEnoughRoom => 'Tempat tidak cukup',
            self::UnitBusy => 'Unit sedang dipakai',
            self::StaffBusy => 'Tidak ada staf bebas',
            default => 'Tidak bisa dipesan',
        };
    }

    /** Whether someone else took the time meanwhile, so another time is the way on. */
    public function isTaken(): bool
    {
        return in_array($this, [self::Occupied, self::UnitBusy, self::StaffBusy, self::InconsistentGroup], true);
    }

    /**
     * Customer-facing message; `$time` is the slot start (HH:MM).
     */
    public function message(string $time = ''): string
    {
        $time = str_replace(':', '.', $time);

        return match ($this) {
            self::NotFound => 'Satu atau lebih jadwal tidak ditemukan atau tidak tersedia.',
            self::ForeignTenant => 'Jadwal tidak sesuai dengan unit bisnis terpilih.',
            self::ForeignService => 'Jadwal tidak sesuai dengan paket layanan terpilih.',
            self::WrongDate => 'Tanggal jadwal tidak sesuai dengan tanggal pemesanan.',
            self::NotOpen => "Jam {$time} tidak tersedia. Pilih jam lain.",
            self::DateClosed => 'Tanggal ini tutup. Pilih tanggal lain.',
            self::Past => "Jam {$time} sudah lewat. Pilih jam lain.",
            self::BookingPolicy => 'Jadwal tidak memenuhi kebijakan pemesanan bisnis.',
            self::ServiceUnavailable => 'Layanan ini sedang tidak tersedia. Pilih layanan lain atau hubungi bisnis.',
            self::Occupied => "Jam {$time} sudah terisi. Pilih jam lain.",
            self::NotEnoughRoom => "Sisa tempat jam {$time} tidak cukup untuk jumlah peserta ini.",
            self::UnitBusy => "Jam {$time} sudah terisi. Pilih jam lain.",
            self::StaffBusy => "Tidak ada staf yang bebas pada jam {$time}. Pilih jam atau staf lain.",
            self::InconsistentGroup => "Jam {$time} belum bisa dipesan. Pilih jam lain.",
        };
    }
}
