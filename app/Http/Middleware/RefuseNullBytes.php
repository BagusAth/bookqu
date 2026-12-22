<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** No form sends a null byte, and PHP's date and password functions fail on one. */
class RefuseNullBytes
{
    public function handle(Request $request, Closure $next): Response
    {
        $input = $request->input();
        array_walk_recursive($input, function (mixed $value): void {
            abort_if(is_string($value) && str_contains($value, "\0"), 400);
        });

        return $next($request);
    }
}
