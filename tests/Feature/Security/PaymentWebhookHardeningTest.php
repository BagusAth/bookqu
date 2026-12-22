<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Domain\Payment\PaymentState;
use App\Models\Payment;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SEC-6: the Midtrans webhook does not reveal which order ids exist, and both
 * payment webhooks are throttled.
 */
class PaymentWebhookHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_order_and_wrong_signature_get_the_same_answer(): void
    {
        $this->pendingMidtransPayment();
        $unsigned = ['status_code' => '200', 'gross_amount' => '50000.00', 'signature_key' => 'guess'];

        $existing = $this->postJson(route('midtrans.webhook'), ['order_id' => 'BKG-SEC6-EXISTS'] + $unsigned);
        $missing = $this->postJson(route('midtrans.webhook'), ['order_id' => 'BKG-SEC6-MISSING'] + $unsigned);

        $existing->assertForbidden()->assertExactJson(['message' => 'Invalid signature']);
        $missing->assertForbidden()->assertExactJson(['message' => 'Invalid signature']);
        $this->assertSame(PaymentState::STATUS_PENDING, Payment::withoutGlobalScopes()->where('order_id', 'BKG-SEC6-EXISTS')->value('status'));
    }

    public function test_payment_webhooks_are_throttled_per_ip(): void
    {
        foreach (range(1, 120) as $attempt) {
            $this->postJson(route('midtrans.webhook'), [])->assertStatus(400);
        }

        $this->postJson(route('midtrans.webhook'), [])->assertTooManyRequests();
        $this->postJson(route('singapay.webhook.transaction'), [])->assertTooManyRequests();
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->postJson(route('midtrans.webhook'), [])->assertStatus(400);
    }

    public function test_a_notification_is_refused_while_no_server_key_is_configured(): void
    {
        $this->pendingMidtransPayment();

        foreach (['', '  ', null] as $key) {
            config(['payment.drivers.midtrans.server_key' => $key]);
            $this->postJson(route('midtrans.webhook'), [
                'order_id' => 'BKG-SEC6-EXISTS', 'status_code' => '200', 'gross_amount' => '50000.00',
                'transaction_status' => 'settlement',
                'signature_key' => hash('sha512', 'BKG-SEC6-EXISTS'.'200'.'50000.00'.$key),
            ])->assertForbidden()->assertExactJson(['message' => 'Invalid signature']);
        }

        $this->assertSame(PaymentState::STATUS_PENDING, Payment::withoutGlobalScopes()->where('order_id', 'BKG-SEC6-EXISTS')->value('status'));
    }

    public function test_malformed_fields_get_the_same_answer_as_a_wrong_signature(): void
    {
        $this->pendingMidtransPayment();

        foreach (['BKG-SEC6-EXISTS', 'BKG-SEC6-MISSING'] as $orderId) {
            $payload = ['order_id' => $orderId, 'status_code' => '200', 'gross_amount' => '50000.00', 'signature_key' => 'guess'];
            foreach (array_keys($payload) as $field) {
                $this->postJson(route('midtrans.webhook'), [$field => [$payload[$field]]] + $payload)
                    ->assertForbidden()->assertExactJson(['message' => 'Invalid signature']);
            }
        }
    }

    private function pendingMidtransPayment(): void
    {
        $tenant = Tenant::factory()->create();
        Payment::create([
            'idtenant' => $tenant->id,
            'tipe' => PaymentState::TIPE_BOOKING,
            'jumlah' => 50000,
            'status' => PaymentState::STATUS_PENDING,
            'metode' => PaymentState::METODE_MIDTRANS,
            'order_id' => 'BKG-SEC6-EXISTS',
            'nama_pembayar' => 'Oracle Test',
            'email_pembayar' => 'oracle@test.com',
            'hp_pembayar' => '08123456789',
        ]);
    }
}
