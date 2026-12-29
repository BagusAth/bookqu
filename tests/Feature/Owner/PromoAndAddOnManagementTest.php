<?php

declare(strict_types=1);

namespace Tests\Feature\Owner;

use App\Actions\Subscription\CreateTrialSubscription;
use App\Models\AdditionalItem;
use App\Models\Payment;
use App\Models\Service;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Rules of the promo and add-on forms that a request can break without the owner noticing:
 * reserved stock and quota, defaults of fields the form leaves out, and tenant ownership.
 */
class PromoAndAddOnManagementTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    private Tenant $otherTenant;

    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-11-13 10:00:00');
        $owner = User::factory()->create(['role' => 'owner', 'email_verified_at' => now()]);
        $this->tenant = Tenant::factory()->create(['iduser' => $owner->id]);
        app(CreateTrialSubscription::class)->execute($this->tenant);
        $this->service = Service::factory()->create(['idtenant' => $this->tenant->id]);
        $this->otherTenant = Tenant::factory()->create();
        $this->actingAs($owner);
    }

    public function test_a_new_promo_stores_defaults_an_uppercase_code_and_sorted_unique_days(): void
    {
        $this->post(route('owner.promos.store'), $this->promoForm(['code' => 'hemat', 'valid_days' => ['5', '1', '5'], 'valid_from_time' => '10:00', 'valid_until_time' => '12:00']))
            ->assertRedirect(route('owner.promos'))
            ->assertSessionHas('sukses', 'Promo HEMAT dibuat.');

        $promo = Voucher::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->firstOrFail();
        $this->assertSame(['HEMAT', true, 'all', 0, null, '1,5'], [$promo->code, $promo->is_active, $promo->applicable_services, $promo->used_count, $promo->usage_limit, $promo->valid_days]);
        $this->assertSame('0.00', $promo->min_spending);
        $this->assertStringStartsWith('10:00', (string) $promo->valid_from_time);
    }

    public function test_an_active_field_sent_empty_creates_an_inactive_promo_and_add_on(): void
    {
        $this->post(route('owner.promos.store'), $this->promoForm(['is_active' => '']))->assertSessionHasNoErrors();
        $this->post(route('owner.services.add-ons.store'), ['name' => 'Handuk', 'price' => 5000, 'is_active' => ''])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('vouchers', ['code' => 'HEMAT', 'is_active' => false]);
        $this->assertDatabaseHas('additional_items', ['name' => 'Handuk', 'is_active' => false]);
    }

    public function test_a_promo_code_is_unique_only_inside_the_business(): void
    {
        $this->promo(['idtenant' => $this->otherTenant->id]);
        $this->post(route('owner.promos.store'), $this->promoForm())->assertSessionHasNoErrors();
        $this->post(route('owner.promos.store'), $this->promoForm())->assertSessionHasErrors('code');

        $own = Voucher::withoutGlobalScopes()->where('idtenant', $this->tenant->id)->sole();
        $this->put(route('owner.promos.update', $own->id), $this->promoForm(['is_active' => 1]))
            ->assertRedirect(route('owner.promos'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('sukses', 'Promo HEMAT disimpan.');
    }

    public function test_a_promo_update_without_quiet_hour_fields_keeps_them_and_an_empty_one_clears_them(): void
    {
        $promo = $this->promo(['valid_days' => '1,2', 'valid_from_time' => '10:00:00', 'valid_until_time' => '12:00:00']);

        $this->put(route('owner.promos.update', $promo->id), $this->promoForm(['is_active' => 1]))->assertSessionHasNoErrors();
        $this->assertSame('1,2', $promo->refresh()->valid_days);

        $this->put(route('owner.promos.update', $promo->id), $this->promoForm(['is_active' => 0, 'valid_days' => '']))->assertSessionHasNoErrors();
        $promo->refresh();
        $this->assertSame([null, null, false], [$promo->valid_days, $promo->valid_from_time, $promo->is_active]);
    }

    public function test_a_promo_quota_cannot_go_below_its_uses_and_active_orders(): void
    {
        $promo = $this->promo(['usage_limit' => 5, 'used_count' => 2]);
        $this->reserve('voucher_id', $promo->id, 1);

        $this->from(route('owner.promos'))->put(route('owner.promos.update', $promo->id), $this->promoForm(['usage_limit' => 2, 'is_active' => 1]))
            ->assertRedirect(route('owner.promos'))
            ->assertSessionHasErrors(['usage_limit' => 'Kuota lebih kecil dari pemakaian dan pesanan aktif.']);
        $this->assertSame(5, $promo->refresh()->usage_limit);

        $this->put(route('owner.promos.update', $promo->id), $this->promoForm(['usage_limit' => 3, 'is_active' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(3, $promo->refresh()->usage_limit);
    }

    public function test_a_promo_and_an_add_on_held_by_an_active_payment_cannot_be_deleted(): void
    {
        $promo = $this->promo();
        $item = $this->addOn(['stock' => 3]);
        $this->reserve('voucher_id', $promo->id, 1);
        $this->reserve('additional_item_id', $item->id, 2);

        $this->delete(route('owner.promos.destroy', $promo->id))
            ->assertSessionHasErrors(['voucher' => 'Promo masih dipesan oleh pembayaran aktif.']);
        $this->delete(route('owner.services.add-ons.destroy', $item->id))
            ->assertSessionHasErrors(['stock' => 'Tambahan masih dipesan oleh pembayaran aktif.']);

        $this->assertModelExists($promo);
        $this->assertModelExists($item);
    }

    public function test_add_on_stock_cannot_go_below_active_orders(): void
    {
        $item = $this->addOn(['stock' => 3]);
        $this->reserve('additional_item_id', $item->id, 2);
        $form = ['name' => 'Handuk', 'price' => 5000, 'is_active' => 1];

        foreach ([['stock' => 1], []] as $stock) {
            $this->put(route('owner.services.add-ons.update', $item->id), $form + $stock)
                ->assertSessionHasErrors(['stock' => 'Stok masih dipesan oleh pembayaran aktif.']);
        }
        $this->assertSame(3, $item->refresh()->stock);

        $this->put(route('owner.services.add-ons.update', $item->id), $form + ['stock' => 2])->assertSessionHasNoErrors();
        $this->assertSame(2, $item->refresh()->stock);
    }

    public function test_an_add_on_update_replaces_its_services_and_becomes_unlimited_without_stock(): void
    {
        $item = $this->addOn(['stock' => 3]);
        $item->services()->attach($this->service->id);

        $this->put(route('owner.services.add-ons.update', $item->id), ['name' => 'Handuk Besar', 'price' => 7000, 'is_active' => 0])
            ->assertRedirect(route('owner.services', ['tab' => 'add-ons']))
            ->assertSessionHas('sukses', 'Tambahan "Handuk Besar" diperbarui.');

        $item->refresh();
        $this->assertSame([null, true, false], [$item->stock, $item->is_unlimited, $item->is_active]);
        $this->assertSame(0, $item->services()->count());
    }

    public function test_toggling_an_add_on_switches_its_status(): void
    {
        $item = $this->addOn();

        $this->patch(route('owner.services.add-ons.toggle', $item->id))
            ->assertRedirect(route('owner.services', ['tab' => 'add-ons']))
            ->assertSessionHas('sukses', 'Tambahan "Handuk" dinonaktifkan.');
        $this->assertFalse($item->refresh()->is_active);
    }

    public function test_another_business_promo_and_add_on_are_not_found_even_with_an_invalid_form(): void
    {
        $promo = $this->promo(['idtenant' => $this->otherTenant->id]);
        $item = $this->addOn(['idtenant' => $this->otherTenant->id]);

        $this->put(route('owner.promos.update', $promo->id), [])->assertNotFound();
        $this->put(route('owner.promos.update', $promo->id), $this->promoForm(['is_active' => 1]))->assertNotFound();
        $this->patch(route('owner.promos.toggle', $promo->id))->assertNotFound();
        $this->put(route('owner.services.add-ons.update', $item->id), [])->assertNotFound();
        $this->put(route('owner.services.add-ons.update', $item->id), ['name' => 'X', 'price' => 1, 'is_active' => 1])->assertNotFound();
        $this->patch(route('owner.services.add-ons.toggle', $item->id))->assertNotFound();
        $this->delete(route('owner.services.add-ons.destroy', $item->id))->assertNotFound();
    }

    public function test_an_add_on_rejects_another_business_service(): void
    {
        $foreign = Service::factory()->create(['idtenant' => $this->otherTenant->id]);

        $this->post(route('owner.services.add-ons.store'), ['name' => 'Handuk', 'price' => 5000, 'service_ids' => [$foreign->id]])
            ->assertSessionHasErrors('service_ids.0');
        $this->assertDatabaseCount('additional_items', 0);
    }

    public function test_promo_tabs_split_the_promos_by_period_and_search_filters_them(): void
    {
        $this->promo(['code' => 'JALAN', 'applicable_services' => (string) $this->service->id]);
        $this->promo(['code' => 'NANTI', 'start_date' => '2026-11-20', 'end_date' => '2026-11-30']);
        $this->promo(['code' => 'LEWAT', 'end_date' => '2026-11-01']);
        $this->promo(['code' => 'MATI', 'is_active' => false]);
        $this->promo(['code' => 'ASING', 'idtenant' => $this->otherTenant->id]);

        foreach (['active' => ['JALAN'], 'scheduled' => ['NANTI'], 'expired' => ['LEWAT'], 'all' => ['JALAN', 'LEWAT', 'MATI', 'NANTI']] as $tab => $codes) {
            $response = $this->get(route('owner.promos', ['tab' => $tab]))->assertOk();
            $this->assertSame($codes, $response->viewData('vouchers')->pluck('code')->sort()->values()->all());
            $this->assertSame(['active' => 1, 'scheduled' => 1, 'expired' => 1, 'all' => 4], $response->viewData('tabCounts'));
        }

        $states = $response->viewData('cards')->pluck('state')->sort()->values()->all();
        $this->assertSame(['Aktif', 'Berakhir', 'Nonaktif', 'Terjadwal'], $states);
        $this->assertContains($this->service->namalayanan, $response->viewData('cards')->pluck('services'));

        $found = $this->get(route('owner.promos', ['tab' => 'all', 'search' => 'NAN']))->assertOk();
        $this->assertSame(['NANTI'], $found->viewData('vouchers')->pluck('code')->all());
    }

    public function test_choosing_services_without_ticking_one_is_refused_and_never_means_all_services(): void
    {
        $empty = ['service_scope' => 'some', 'applicable_services' => ''];
        $message = ['applicable_services' => 'Pilih minimal satu layanan, atau pilih "Semua layanan".'];
        $promo = $this->promo(['code' => 'LAMA', 'applicable_services' => (string) $this->service->id]);

        $this->post(route('owner.promos.store'), $this->promoForm($empty))->assertSessionHasErrors($message);
        $this->put(route('owner.promos.update', $promo->id), $this->promoForm($empty + ['is_active' => 1]))->assertSessionHasErrors($message);
        $this->assertSame([(string) $this->service->id], Voucher::withoutGlobalScopes()->pluck('applicable_services')->all());

        $this->post(route('owner.promos.store'), $this->promoForm(['service_scope' => 'some', 'applicable_services' => [$this->service->id]]))->assertSessionHasNoErrors();
        $this->put(route('owner.promos.update', $promo->id), $this->promoForm(['code' => 'LAMA', 'service_scope' => 'all', 'applicable_services' => '', 'is_active' => 1]))->assertSessionHasNoErrors();
        $this->assertSame(['HEMAT' => (string) $this->service->id, 'LAMA' => 'all'], Voucher::withoutGlobalScopes()->orderBy('code')->pluck('applicable_services', 'code')->all());
    }

    public function test_a_refused_choice_of_services_stays_chosen_with_its_message(): void
    {
        $this->from(route('owner.promos.create'))->followingRedirects()
            ->post(route('owner.promos.store'), $this->promoForm(['_form' => 'promo-create', 'service_scope' => 'some', 'applicable_services' => '']))
            ->assertSee('data-field-error="applicable_services"', false)
            ->assertSee('value="some" checked', false);
    }

    public function test_a_promo_without_quota_left_is_not_active_and_cannot_be_shared(): void
    {
        $this->promo(['code' => 'HABIS', 'usage_limit' => 10, 'used_count' => 10]);
        $this->promo(['code' => 'SISA', 'usage_limit' => 1200, 'used_count' => 1100, 'start_date' => '2026-11-01', 'end_date' => '2027-01-31']);

        $active = $this->get(route('owner.promos'))->assertOk()->assertSee('Bagikan SISA')->assertSee('1.100 dari 1.200');
        $this->assertSame(['SISA'], $active->viewData('vouchers')->pluck('code')->all());
        $this->assertSame('1 Nov 2026 – 31 Jan 2027', $active->viewData('cards')->first()['period']);

        $ended = $this->get(route('owner.promos', ['tab' => 'expired']))->assertOk()->assertSee('Tambah kuota HABIS')->assertDontSee('Bagikan HABIS');
        $this->assertSame(['Kuota habis'], $ended->viewData('cards')->pluck('state')->all());
        $this->assertSame(['active' => 1, 'scheduled' => 0, 'expired' => 1, 'all' => 2], $ended->viewData('tabCounts'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function promoForm(array $overrides = []): array
    {
        return $overrides + ['code' => 'HEMAT', 'discount_type' => 'fixed', 'discount_value' => 10000];
    }

    /** @param  array<string, mixed>  $overrides */
    private function promo(array $overrides = []): Voucher
    {
        return Voucher::create($overrides + [
            'idtenant' => $this->tenant->id, 'code' => 'HEMAT', 'discount_type' => 'fixed', 'discount_value' => 10000,
            'used_count' => 0, 'applicable_services' => 'all', 'is_active' => true,
        ]);
    }

    /** @param  array<string, mixed>  $overrides */
    private function addOn(array $overrides = []): AdditionalItem
    {
        return AdditionalItem::create($overrides + [
            'idtenant' => $this->tenant->id, 'name' => 'Handuk', 'price' => 5000, 'is_unlimited' => ! isset($overrides['stock']), 'is_active' => true,
        ]);
    }

    private function reserve(string $column, int $id, int $quantity): void
    {
        $payment = Payment::factory()->create(['idtenant' => $this->tenant->id, 'tipe' => 'booking', 'status' => 'pending']);
        DB::table('booking_pricing_reservations')->insert(['payment_id' => $payment->id, $column => $id, 'quantity' => $quantity]);
    }

    public function test_add_ons_that_need_the_owner_come_first_and_can_be_filtered_by_stock(): void
    {
        foreach (['Cukup' => 4, 'Tanpa akhir' => null, 'Sisa tiga' => 3, 'Kosong' => 0] as $name => $stock) {
            AdditionalItem::create(['idtenant' => $this->tenant->id, 'name' => $name, 'price' => 5000, 'stock' => $stock, 'is_unlimited' => $stock === null]);
        }
        AdditionalItem::create(['idtenant' => $this->otherTenant->id, 'name' => 'Milik lain', 'price' => 5000, 'stock' => 0, 'is_unlimited' => false]);
        $names = fn (array $query): array => $this->get(route('owner.services', ['tab' => 'add-ons'] + $query))->assertOk()->viewData('items')->pluck('name')->all();

        $this->assertSame(['Kosong', 'Sisa tiga', 'Cukup', 'Tanpa akhir'], $names([]));
        $this->assertSame(['Sisa tiga'], $names(['stok' => 'hampir']));
        $this->assertSame(['Kosong'], $names(['stok' => 'habis']));
        $this->assertSame([], $names(['stok' => 'habis', 'search' => 'Sisa']));
        $this->assertSame(['Kosong', 'Sisa tiga', 'Cukup', 'Tanpa akhir'], $names(['stok' => 'lain']));
        $this->assertSame([], $names(['search' => '%']));
        $this->assertSame(['' => 4, 'hampir' => 1, 'habis' => 1], $this->get(route('owner.services', ['tab' => 'add-ons']))->viewData('counts'));
    }
}
