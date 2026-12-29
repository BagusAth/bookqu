<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One email of BookQu or of a business (BQ-216): the parts of the letter in the order they are read. The views
 * `emails.letter` and `emails.letter-text` draw every letter, so all mails share one form. Every text is plain text.
 */
final class Letter
{
    public const VIEWS = ['html' => 'emails.letter', 'text' => 'emails.letter-text'];

    /** @var array<string, mixed> */
    private array $parts = [
        'preheader' => '', 'picture' => null, 'drawing' => false, 'pill' => null, 'badge' => null, 'title' => '', 'text' => null,
        'blocks' => [], 'action' => null, 'more' => [], 'small' => null, 'footer' => [], 'footerLink' => null, 'fallback' => false,
    ];

    /** @param array{name: string, logo: ?string, initials: string, tile: string, onTile: string, band: string, bandDark: string, action: string, onAction: string, soft: string, softStrong: string, ink: string} $brand */
    private function __construct(public readonly string $subject, private array $brand) {}

    /** A letter of BookQu itself: to an owner, a team member or an account. */
    public static function fromBookQu(string $subject): self
    {
        $letter = new self($subject, ['name' => 'BookQu', 'logo' => self::file('images/logo-icon.png'), 'initials' => 'BQ'] + self::colors(new Tenant));
        $letter->parts['footer'] = ['BookQu · Pesan otomatis'];

        return $letter;
    }

    /** A letter that BookQu sends to a customer in the name of a business. */
    public static function fromBusiness(string $subject, Tenant $tenant): self
    {
        $name = (string) $tenant->namabisnis;
        $letter = new self($subject, [
            'name' => $name,
            'logo' => $tenant->logo_path ? url(Storage::url($tenant->logo_path)) : null,
            'initials' => Initials::of($name),
        ] + self::colors($tenant));
        $letter->parts['footer'] = ["Dikirim atas nama {$name}.", 'Didukung oleh BookQu'];

        return $letter;
    }

    /** The line an inbox shows after the subject. */
    public function preheader(string $text): self
    {
        return $this->with('preheader', $text);
    }

    /** The picture of the service: the photo of the owner, or the drawing the customer saw while booking. */
    public function servicePicture(?string $photoUrl, ?string $serviceName): self
    {
        $this->parts['drawing'] = $photoUrl === null;

        return $this->with('picture', $photoUrl === null
            ? self::file('images/email/layanan-'.ServiceArtwork::variantFor($serviceName).'-'.ServiceArtwork::sceneFor($serviceName).'.png')
            : (Str::startsWith($photoUrl, ['http://', 'https://']) ? $photoUrl : url($photoUrl)));
    }

    /** One of the account drawings: `surat`, `kunci`, `perisai` or `dokumen`. */
    public function accountPicture(string $name): self
    {
        $this->parts['drawing'] = true;

        return $this->with('picture', self::file("images/email/akun-{$name}.png"));
    }

    /** @param 'success'|'warning'|'danger'|'brand' $tone */
    public function pill(string $label, string $tone = 'success'): self
    {
        return $this->with('pill', ['label' => $label, 'tone' => $tone]);
    }

    /** The initials of a business inside a letter of BookQu. */
    public function badge(string $name): self
    {
        return $this->with('badge', Initials::of($name));
    }

    public function title(string $title, ?string $text = null): self
    {
        $this->parts['text'] = $text;

        return $this->with('title', $title);
    }

    /** Date and time side by side. */
    public function when(string $date, string $year, string $start, ?string $end, bool $framed = false): self
    {
        return $this->block('when', compact('date', 'year', 'start', 'end', 'framed'));
    }

    /** A schedule that no longer counts, struck through; an arrow leads to the new one. */
    public function formerly(string $schedule, bool $arrow = true): self
    {
        return $this->block('formerly', ['text' => $schedule, 'arrow' => $arrow]);
    }

    /** @param array<string, string|int|null> $rows label => value; an empty value leaves the row out */
    public function facts(array $rows, ?string $heading = null): self
    {
        $rows = array_filter($rows, fn (string|int|null $value): bool => $value !== null && $value !== '');

        return $rows === [] ? $this : $this->block('facts', ['rows' => array_map(strval(...), $rows), 'heading' => $heading]);
    }

    public function paragraph(string $text, ?string $linkLabel = null, ?string $linkUrl = null): self
    {
        return $this->block('text', ['text' => $text, 'link' => $linkLabel !== null && $linkUrl !== null ? [$linkLabel, $linkUrl] : null]);
    }

    public function note(string $label, string $text): self
    {
        return $this->block('note', compact('label', 'text'));
    }

    /** One large figure with the words that explain it. */
    public function figure(string $value, ?string $over = null, ?string $under = null): self
    {
        return $this->block('figure', compact('value', 'over', 'under'));
    }

    /** A green box: money that comes, or nothing left to do. */
    public function good(string $text, ?string $amount = null): self
    {
        return $this->block('good', compact('text', 'amount'));
    }

    /** @param list<array{value: string, label: string, percent?: float}> $tiles */
    public function tiles(array $tiles): self
    {
        return $this->block('tiles', ['tiles' => $tiles]);
    }

    public function meter(float $percent): self
    {
        return $this->block('meter', ['percent' => max(0, min(100, (int) round($percent)))]);
    }

    public function stars(): self
    {
        return $this->block('stars', []);
    }

    /** The dashed line of a ticket. */
    public function cut(): self
    {
        return $this->block('cut', []);
    }

    public function action(string $label, ?string $url): self
    {
        return $url === null ? $this : $this->with('action', ['label' => $label, 'url' => $url]);
    }

    /** A second way on, as an outlined button; without a main button it becomes that one, unless it stays `quiet`. */
    public function more(string $label, ?string $url, bool $quiet = false): self
    {
        if ($url === null) {
            return $this;
        }
        if ($this->parts['action'] === null && ! $quiet) {
            return $this->action($label, $url);
        }
        $this->parts['more'][] = ['label' => $label, 'url' => $url];

        return $this;
    }

    /** Small words under the buttons. */
    public function small(string $text): self
    {
        return $this->with('small', $text);
    }

    /** Replaces the footer lines. */
    public function footer(string ...$lines): self
    {
        return $this->with('footer', array_values($lines));
    }

    /** Footer of the notices that an owner can switch off. */
    public function forOwners(): self
    {
        $this->parts['footerLink'] = ['label' => 'Atur notifikasi email', 'url' => route('owner.settings', ['tab' => 'notifications'])];

        return $this->footer('BookQu · Pesan otomatis untuk pemilik bisnis');
    }

    /** Also shows the full link, for mails that are useless without their button. */
    public function withFallbackLink(): self
    {
        return $this->with('fallback', true);
    }

    /** @return array{letter: array<string, mixed>} */
    public function viewData(): array
    {
        return ['letter' => ['subject' => $this->subject, 'brand' => $this->brand] + $this->parts];
    }

    public function toMail(): MailMessage
    {
        $message = (new MailMessage)->subject($this->subject)->view(self::VIEWS, $this->viewData());
        // The same words for readers of the message itself; the view draws the parts.
        $message->introLines = array_values(array_filter([
            $this->parts['title'], $this->parts['text'],
            ...array_map(fn (array $block): ?string => $block['text'] ?? null, $this->parts['blocks']),
        ]));

        return $this->parts['action'] === null ? $message : $message->action($this->parts['action']['label'], $this->parts['action']['url']);
    }

    private function with(string $part, mixed $value): self
    {
        $this->parts[$part] = $value;

        return $this;
    }

    /** @param array<string, mixed> $values */
    private function block(string $type, array $values): self
    {
        $this->parts['blocks'][] = ['type' => $type] + $values;

        return $this;
    }

    /** A third of the brand colour on white. */
    private static function pale(string $hex): string
    {
        return '#'.implode('', array_map(
            fn (string $channel): string => sprintf('%02X', (int) round(255 - (255 - hexdec($channel)) * 0.32)),
            str_split(ltrim($hex, '#'), 2),
        ));
    }

    /** Pictures come from the address of the app, never from the Host header of a request (BQ-173). */
    private static function file(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.$path;
    }

    /** @return array{tile: string, onTile: string, band: string, bandDark: string, action: string, onAction: string, soft: string, softStrong: string, ink: string} */
    private static function colors(Tenant $tenant): array
    {
        $brand = StorefrontBranding::for($tenant);
        $tone = BrandTone::of($brand['color']);

        return [
            'tile' => $brand['cover'], 'onTile' => $brand['onPrimary'],
            'band' => $tone->isNeutral() ? '#DDDBE4' : self::pale($brand['color']),
            'bandDark' => $tone->isNeutral() ? '#2B2937' : BrandTone::hexFor(0.32, min($tone->chroma, 0.09), $tone->hue),
            'action' => $brand['action'], 'onAction' => $brand['onAction'],
            'soft' => $brand['tint'], 'softStrong' => $brand['tintStrong'], 'ink' => $brand['primaryText'],
        ];
    }
}
