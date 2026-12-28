<?php

declare(strict_types=1);

namespace App\Actions\Integrations;

use App\Infrastructure\Integrations\PublicWebhookTarget;
use App\Infrastructure\Integrations\WebhookReplay;
use App\Models\OwnerApiKey;
use App\Models\Tenant;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use Illuminate\Validation\ValidationException;

final class ManageOwnerApiCredentials
{
    /** The news a business system can receive, in the words of the portal. */
    public const EVENTS = [
        'booking.created' => 'Booking baru',
        'booking.paid' => 'Dibayar',
        'booking.cancelled' => 'Dibatalkan',
        'booking.completed' => 'Selesai',
        'booking.no_show' => 'Tidak datang',
        'booking.rescheduled' => 'Pindah jadwal',
    ];

    public function __construct(private PublicWebhookTarget $targets, private WebhookReplay $replay) {}

    /** @return array<string, mixed> */
    public function overview(Tenant $tenant): array
    {
        $endpoints = WebhookEndpoint::where('idtenant', $tenant->id)->latest('id')->get(['id', 'name', 'url']);

        return [
            'keys' => OwnerApiKey::where('idtenant', $tenant->id)->whereNull('revoked_at')->latest('id')
                ->get(['id', 'name', 'prefix', 'created_at']),
            'events' => self::EVENTS,
            'endpoints' => $endpoints,
            'deliveries' => WebhookDelivery::where('idtenant', $tenant->id)->latest('id')->limit(20)
                ->get(['id', 'idtenant', 'endpoint_id', 'event_id', 'event_name', 'attempts', 'http_status', 'elapsed_ms', 'status', 'created_at'])
                ->each(function (WebhookDelivery $delivery) use ($endpoints): void {
                    $delivery->setAttribute('can_redeliver', $this->replay->canReplay($delivery));
                    $delivery->setAttribute('event_label', self::EVENTS[$delivery->event_name] ?? ($delivery->event_name === 'webhook.test' ? 'Kabar uji' : 'Kabar lain'));
                    $delivery->setAttribute('endpoint_name', $endpoints->firstWhere('id', $delivery->endpoint_id)?->name);
                    $delivery->setAttribute('status_label', self::outcome((string) $delivery->status, (int) $delivery->attempts));
                }),
        ];
    }

    private static function outcome(string $status, int $attempts): string
    {
        return match ($status) {
            'pending' => $attempts > 0 ? 'Belum terkirim, sudah dicoba '.$attempts.' kali' : 'Menunggu dikirim',
            'delivered' => $attempts > 1 ? 'Terkirim setelah dicoba '.$attempts.' kali' : 'Terkirim',
            'failed' => 'Gagal, dicoba '.$attempts.' kali',
            'skipped' => 'Tidak dikirim',
            default => 'Hasilnya tidak diketahui',
        };
    }

    public function createKey(Tenant $tenant, string $name): string
    {
        $key = 'bq_'.bin2hex(random_bytes(32));
        OwnerApiKey::create([
            'idtenant' => $tenant->id, 'name' => $name, 'prefix' => substr($key, 0, 12), 'digest' => hash('sha256', $key),
        ]);

        return $key;
    }

    public function revoke(Tenant $tenant, int $id): void
    {
        OwnerApiKey::where('idtenant', $tenant->id)->findOrFail($id)->update(['revoked_at' => now()]);
    }

    public function createWebhook(Tenant $tenant, string $name, string $url): string
    {
        if ($this->targets->resolve($url) === null) {
            throw ValidationException::withMessages(['url' => 'Gunakan alamat HTTPS yang mengarah ke host publik.']);
        }

        $secret = bin2hex(random_bytes(32));
        WebhookEndpoint::create(['idtenant' => $tenant->id, 'name' => $name, 'url' => $url, 'secret' => $secret]);

        return $secret;
    }

    public function deleteWebhook(Tenant $tenant, int $id): void
    {
        WebhookEndpoint::where('idtenant', $tenant->id)->findOrFail($id)->delete();
    }
}
