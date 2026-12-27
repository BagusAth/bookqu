<?php

declare(strict_types=1);

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/** The day before (BQ-207). It holds an access link, so it is sent inside the ID-only job and is never queued itself. */
class BookingReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  Collection<int, Booking>  $bookings  the customer's sessions of tomorrow
     */
    public function __construct(
        public Collection $bookings,
        public string $manageUrl,
        public ?Payment $payment = null,
    ) {}

    public function envelope(): Envelope
    {
        $tenant = $this->bookings->firstOrFail()->tenant;

        return new Envelope(subject: 'Pengingat reservasi besok'.($tenant instanceof Tenant ? ' — '.$tenant->namabisnis : ''));
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-reminder',
            with: app(GetCustomerEmailData::class)->execute($this->bookings, $this->manageUrl, $this->payment),
        );
    }
}
