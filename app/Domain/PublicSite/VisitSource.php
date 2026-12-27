<?php

declare(strict_types=1);

namespace App\Domain\PublicSite;

/**
 * Where a visitor of the public pages came from.
 */
enum VisitSource: string
{
    case Direct = 'langsung';
    case Google = 'google';
    case Instagram = 'instagram';
    case WhatsApp = 'whatsapp';
    case Badge = 'badge';
    case Other = 'lainnya';

    /** The value comes from the browser, so anything unknown is "lainnya". */
    public static function fromInput(mixed $value): self
    {
        return is_string($value) ? (self::tryFrom($value) ?? self::Other) : self::Other;
    }

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'Langsung',
            self::Google => 'Google',
            self::Instagram => 'Instagram',
            self::WhatsApp => 'WhatsApp',
            self::Badge => 'Link BookQu di halaman bisnis',
            self::Other => 'Lainnya',
        };
    }
}
