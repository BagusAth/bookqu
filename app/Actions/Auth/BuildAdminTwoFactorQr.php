<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\Domain\Auth\Totp;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * The QR code an authenticator app scans during the admin setup (BQ-177), as SVG.
 */
final class BuildAdminTwoFactorQr
{
    public const SIZE = 220;

    public function svg(User $user, string $secret): string
    {
        $uri = Totp::provisioningUri($secret, (string) $user->email, (string) config('app.name', 'BookQu'));

        return (new Writer(new ImageRenderer(new RendererStyle(self::SIZE, 1), new SvgImageBackEnd)))
            ->writeString($uri);
    }
}
