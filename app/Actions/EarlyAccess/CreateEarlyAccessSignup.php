<?php

declare(strict_types=1);

namespace App\Actions\EarlyAccess;

use App\Domain\EarlyAccess\EarlyAccessWindow;
use App\Models\EarlyAccessSignup;
use App\Notifications\EarlyAccessSignupNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Stores an early access sign-up (BQ-175, FR-PUBLIC-009). The input is already validated and
 * normalized; the unique email index is the final guard when two submissions race.
 */
class CreateEarlyAccessSignup
{
    /** Shown for an address that signed up before. The page adds the ways on: create the account, or sign in. */
    public const ALREADY_SIGNED_UP = 'Email ini sudah terdaftar. Buat akun dengan email ini untuk mengaktifkan Premium.';

    /**
     * @param  array{full_name: string, business_name: string, business_type: string, email: string, whatsapp_number: string}  $data
     *
     * @throws ValidationException when sign-ups are closed or the email signed up in the meantime
     */
    public function execute(array $data): EarlyAccessSignup
    {
        if (! EarlyAccessWindow::isOpen()) {
            throw ValidationException::withMessages(['email' => 'Pendaftaran early access sudah ditutup.']);
        }

        try {
            $signup = EarlyAccessSignup::create([
                'full_name' => $data['full_name'],
                'business_name' => $data['business_name'],
                'business_type' => $data['business_type'],
                'email' => $data['email'],
                'whatsapp_number' => $data['whatsapp_number'],
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => self::ALREADY_SIGNED_UP]);
        }

        $this->confirm($signup);

        return $signup;
    }

    /** The sign-up counts even when the confirmation cannot be sent. */
    private function confirm(EarlyAccessSignup $signup): void
    {
        try {
            Notification::route('mail', $signup->email)->notify(new EarlyAccessSignupNotification);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
