<?php

declare(strict_types=1);

namespace App\Http\Controllers\Owner;

use App\Actions\Integrations\ManageOwnerApiCredentials;
use App\Actions\Integrations\QueueManualWebhook;
use App\Http\Controllers\Controller;
use App\Http\Requests\Integrations\SaveApiCredentialRequest;
use App\Models\Tenant;
use App\Support\OneTimeCredential;
use App\Traits\ResolvesOwnerTenant;
use Illuminate\Http\RedirectResponse;

final class OwnerApiController extends Controller
{
    use ResolvesOwnerTenant;

    public function index(): RedirectResponse
    {
        return redirect()->to(route('owner.settings', ['tab' => 'api']), 301);
    }

    public function createKey(SaveApiCredentialRequest $request, ManageOwnerApiCredentials $action, OneTimeCredential $once): RedirectResponse
    {
        $tenant = $this->tenant();
        $secret = $action->createKey($tenant, (string) $request->validated('name'));

        $once->keep($request->session(), $tenant, 'Kunci API baru', $secret);

        return redirect()->to(route('owner.settings', ['tab' => 'api']));
    }

    public function revokeKey(int $id, ManageOwnerApiCredentials $action): RedirectResponse
    {
        $action->revoke($this->tenant(), $id);

        return redirect()->to(route('owner.settings', ['tab' => 'api']))->with('sukses', 'Kunci API dicabut.');
    }

    public function createWebhook(SaveApiCredentialRequest $request, ManageOwnerApiCredentials $action, OneTimeCredential $once): RedirectResponse
    {
        $tenant = $this->tenant();
        $secret = $action->createWebhook($tenant, (string) $request->validated('name'), (string) $request->validated('url'));

        $once->keep($request->session(), $tenant, 'Kunci rahasia alamat baru', $secret);

        return redirect()->to(route('owner.settings', ['tab' => 'api']));
    }

    public function deleteWebhook(int $id, ManageOwnerApiCredentials $action): RedirectResponse
    {
        $action->deleteWebhook($this->tenant(), $id);

        return redirect()->to(route('owner.settings', ['tab' => 'api']))->with('sukses', 'Alamat kabar dihapus.');
    }

    public function testWebhook(int $id, QueueManualWebhook $webhook): RedirectResponse
    {
        $webhook->test($this->tenant(), $id);

        return redirect()->to(route('owner.settings', ['tab' => 'api']))
            ->with('sukses', 'Kabar uji masuk antrean pengiriman.');
    }

    public function redeliverWebhook(int $id, QueueManualWebhook $webhook): RedirectResponse
    {
        $webhook->redeliver($this->tenant(), $id);

        return redirect()->to(route('owner.settings', ['tab' => 'api']))
            ->with('sukses', 'Kabar masuk antrean pengiriman ulang.');
    }

    private function tenant(): Tenant
    {
        return $this->resolveTenant() ?? abort(404);
    }
}
