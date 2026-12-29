<?php

declare(strict_types=1);

namespace App\Mail;

use App\Support\Letter;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** A mail to a customer in the name of the business. One with an access link is sent inside its ID-only job, never queued itself. */
abstract class CustomerMail extends Mailable
{
    use Queueable, SerializesModels;

    abstract protected function letter(): Letter;

    public function envelope(): Envelope
    {
        $letter = $this->letter()->viewData()['letter'];

        return new Envelope(
            from: new Address((string) config('mail.from.address'), $letter['brand']['name'].' lewat BookQu'),
            subject: $letter['subject'],
        );
    }

    public function content(): Content
    {
        return new Content(view: Letter::VIEWS['html'], text: Letter::VIEWS['text'], with: $this->letter()->viewData());
    }

    /**
     * Date and time, and each session when the visit has several.
     *
     * @param  array<string, mixed>  $data  from GetCustomerEmailData
     */
    protected static function schedule(Letter $letter, array $data, bool $framed = false): Letter
    {
        $ticket = $data['ticket'];
        if ($data['sameDay']) {
            $letter->when($ticket['date'], $ticket['year'], $ticket['start'], $ticket['end'], $framed);
        }

        return $data['sessions'] === [] ? $letter : $letter->facts($data['sessions']);
    }

    /** @param array<string, mixed> $data */
    protected static function moment(array $data): string
    {
        return $data['ticket']['date'].' '.$data['ticket']['start'];
    }
}
