<?php

declare(strict_types=1);

namespace App\Traits;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * An answer that came too late, for example a decision already taken in another tab (409): the owner returns to the
 * page with the reason instead of a bare error page. A request that expects JSON keeps the 409.
 */
trait ReturnsRefusalsToThePage
{
    /** @param  Closure(): void  $action */
    private function orBackWithReason(Request $request, Closure $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (HttpException $refused) {
            if ($refused->getStatusCode() !== 409 || $request->expectsJson()) {
                throw $refused;
            }

            return back()->with('error', $refused->getMessage() ?: 'Booking ini baru saja berubah. Periksa lagi sebelum melanjutkan.');
        }

        return back()->with('sukses', $success);
    }
}
