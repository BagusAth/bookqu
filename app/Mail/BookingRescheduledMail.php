<?php

namespace App\Mail;

use App\Actions\Customer\GetCustomerEmailData;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BookingRescheduledMail extends Mailable
{
    use Queueable, SerializesModels;

    /** @param ?Collection<int, Booking> $group every moved booking, when the reservation has several sessions */
    public function __construct(public Booking $booking, public string $manageUrl, public ?Collection $group = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Jadwal reservasi diubah — '.$this->booking->booking_code,
        );
    }

    public function content(): Content
    {
        $payment = $this->group === null ? null : $this->booking->payment;

        return new Content(
            view: 'emails.booking-rescheduled',
            with: app(GetCustomerEmailData::class)->execute($this->group ?? [$this->booking], $this->manageUrl, $payment instanceof Payment ? $payment : null),
        );
    }
}
