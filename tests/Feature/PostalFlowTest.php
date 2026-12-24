<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\Role;
use App\Models\Audit;
use App\Models\Client;
use App\Models\Order;
use App\Models\PackageSize;
use App\Models\PriceTemplate;
use App\Models\Settlement;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Provon rrugën e plotë të një porosie dhe rregullat e qasjes. */
class PostalFlowTest extends TestCase
{
    use RefreshDatabase;

    private Client $client;

    private Client $other;

    private PriceTemplate $template;

    private int $zone;

    private int $small;

    private int $medium;

    protected function setUp(): void
    {
        parent::setUp();
        $this->zone = Zone::create(['name' => 'Kosovë'])->id;
        $this->small = PackageSize::create(['code' => 'S', 'name' => 'E vogël', 'max_weight' => 2])->id;
        $this->medium = PackageSize::create(['code' => 'M', 'name' => 'Mesatare', 'max_weight' => 5])->id;
        $this->template = PriceTemplate::create(['name' => 'Standard', 'is_default' => true]);
        $this->template->items()->create(['package_size_id' => $this->small, 'zone_id' => $this->zone, 'delivery_price' => 2, 'return_price' => 1]);
        $this->template->items()->create(['package_size_id' => $this->medium, 'zone_id' => $this->zone, 'delivery_price' => 3, 'return_price' => 1.5]);
        $this->client = $this->makeClient('a@test.test');
        $this->other = $this->makeClient('b@test.test');
    }

    private function makeClient(string $email): Client
    {
        $user = User::create(['name' => 'Klient', 'email' => $email, 'password' => 'password', 'role' => Role::Client]);

        return $user->client()->create(['business_name' => $email, 'city' => 'Prishtinë', 'address' => 'Rruga 1', 'price_template_id' => $this->template->id]);
    }

    private function staff(Role $role): User
    {
        return User::firstOrCreate(['email' => $role->value.'@test.test'], ['name' => $role->label(), 'password' => 'password', 'role' => $role]);
    }

    private function orderData(array $override = []): array
    {
        return [...['recipient_name' => 'Arta', 'recipient_phone' => '044123456', 'recipient_city' => 'Pejë', 'recipient_address' => 'Rruga 2',
            'description' => 'Libra', 'package_size_id' => $this->small, 'zone_id' => $this->zone, 'cod_amount' => 50], ...$override];
    }

    /** Krijon një porosi dhe e çon te korrieri përmes API-së. */
    private function orderWithCourier(array $override = []): Order
    {
        $id = $this->actingAs($this->client->user)->postJson('/api/orders', $this->orderData($override))->assertCreated()->json('id');
        $order = Order::find($id);
        $warehouse = $this->staff(Role::Warehouse);
        $this->actingAs($warehouse)->postJson('/api/warehouse/receive', ['code' => $order->code])->assertOk();
        $this->actingAs($warehouse)->postJson('/api/warehouse/dispatch', ['courier_id' => $this->staff(Role::Courier)->id, 'order_ids' => [$id]])->assertOk();

        return $order->fresh();
    }

    private function deliver(Order $order): void
    {
        $this->actingAs($this->staff(Role::Courier))->postJson("/api/deliveries/{$order->id}/deliver")->assertOk();
    }

    private function refuse(Order $order): void
    {
        $this->actingAs($this->staff(Role::Courier))->postJson("/api/deliveries/{$order->id}/refuse", ['reason' => 'refused'])->assertOk();
    }

    private function handOverCash(): void
    {
        $this->actingAs($this->staff(Role::Financier))->postJson('/api/cash', ['courier_id' => $this->staff(Role::Courier)->id])->assertCreated();
    }

    public function test_guest_cannot_use_the_api(): void
    {
        $this->getJson('/api/orders')->assertUnauthorized();
        $this->get('/paneli')->assertRedirect('/login');
    }

    public function test_login_works_and_password_is_hashed(): void
    {
        $this->assertNotSame('password', $this->client->user->password);
        $this->post('/login', ['email' => 'a@test.test', 'password' => 'gabim'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'a@test.test', 'password' => 'password'])->assertRedirect('/paneli');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_log_in(): void
    {
        $this->client->user->update(['is_active' => false]);
        $this->post('/login', ['email' => 'a@test.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_order_takes_price_from_client_template(): void
    {
        $this->actingAs($this->client->user)->postJson('/api/orders', $this->orderData(['package_size_id' => $this->medium, 'delivery_cost' => 0]))
            ->assertCreated()->assertJson(['delivery_cost' => '3.00', 'return_cost' => '1.50']);
    }

    public function test_order_validation(): void
    {
        $this->actingAs($this->client->user)->postJson('/api/orders', $this->orderData(['recipient_phone' => 'abc', 'cod_amount' => -5]))
            ->assertUnprocessable()->assertJsonValidationErrors(['recipient_phone', 'cod_amount']);
    }

    public function test_client_sees_only_own_orders(): void
    {
        $order = $this->orderWithCourier();
        $this->actingAs($this->other->user)->getJson("/api/orders/{$order->id}")->assertNotFound();
        $this->actingAs($this->other->user)->getJson('/api/orders')->assertJsonPath('total', 0);
        $this->actingAs($this->other->user)->get("/porosite/{$order->id}/etiketa")->assertNotFound();
    }

    public function test_client_cannot_do_staff_work(): void
    {
        $this->actingAs($this->client->user);
        $this->getJson('/api/reports/profit?from=2026-01-01&to=2026-12-31')->assertForbidden();
        $this->getJson('/api/cash')->assertForbidden();
        $this->postJson('/api/users', [])->assertForbidden();
        $this->getJson('/api/audits')->assertForbidden();
        $this->get('/stafi')->assertForbidden();
    }

    public function test_courier_cannot_deliver_someone_elses_order(): void
    {
        $order = $this->orderWithCourier();
        $stranger = User::create(['name' => 'X', 'email' => 'x@test.test', 'password' => 'password', 'role' => Role::Courier]);
        $this->actingAs($stranger)->postJson("/api/deliveries/{$order->id}/deliver")->assertNotFound();
    }

    public function test_order_cannot_skip_steps(): void
    {
        $order = $this->orderWithCourier();
        $this->deliver($order);
        $this->actingAs($this->staff(Role::Courier))->postJson("/api/deliveries/{$order->id}/deliver")->assertUnprocessable();
        $this->actingAs($this->client->user)->postJson("/api/orders/{$order->id}/cancel")->assertUnprocessable();
    }

    public function test_settlement_pays_cod_minus_transport(): void
    {
        $this->deliver($this->orderWithCourier(['cod_amount' => 50]));
        $this->deliver($this->orderWithCourier(['cod_amount' => 30, 'package_size_id' => $this->medium]));

        // Para se paratë të dorëzohen në arkë, nuk ka çka të barazohet
        $this->actingAs($this->client->user)->postJson('/api/settlements')->assertUnprocessable();
        $this->handOverCash();

        $id = $this->actingAs($this->client->user)->postJson('/api/settlements')->assertCreated()
            ->assertJson(['cod_total' => '80.00', 'delivery_total' => '5.00', 'net_amount' => '75.00'])->json('id');

        // E njëjta porosi nuk barazohet dy herë
        $this->postJson('/api/settlements')->assertUnprocessable();
        $this->putJson("/api/settlements/{$id}", ['status' => 'paid', 'payment_method' => 'cash'])->assertForbidden();

        $this->actingAs($this->staff(Role::Financier))->putJson("/api/settlements/{$id}", ['status' => 'paid', 'payment_method' => 'cash'])->assertOk();
        $this->putJson("/api/settlements/{$id}", ['status' => 'rejected', 'staff_note' => 'x'])->assertUnprocessable();
    }

    public function test_rejected_settlement_releases_orders(): void
    {
        $this->deliver($this->orderWithCourier());
        $this->handOverCash();
        $id = $this->actingAs($this->client->user)->postJson('/api/settlements')->json('id');
        $this->actingAs($this->staff(Role::Financier))->putJson("/api/settlements/{$id}", ['status' => 'rejected', 'staff_note' => 'Gabim'])->assertOk();
        $this->actingAs($this->client->user)->postJson('/api/settlements')->assertCreated();
        $this->assertSame(2, Settlement::count());
    }

    public function test_refusal_return_and_cost_is_deducted(): void
    {
        $this->deliver($this->orderWithCourier(['cod_amount' => 50]));
        $refused = $this->orderWithCourier(['cod_amount' => 40]);
        $this->actingAs($this->staff(Role::Courier))->postJson("/api/deliveries/{$refused->id}/refuse", ['reason' => 'refused'])->assertOk();

        $manager = $this->staff(Role::RefusalManager);
        $refusal = $refused->refusals()->first();
        $this->actingAs($manager)->postJson('/api/refusals/receive', ['code' => $refused->code])->assertOk();
        $this->actingAs($manager)->putJson("/api/refusals/{$refusal->id}", ['decision' => 'return'])->assertOk();
        $request = $this->actingAs($this->client->user)->postJson('/api/return-requests')->assertCreated()->json('id');
        $this->actingAs($manager)->putJson("/api/return-requests/{$request}", ['status' => 'completed'])->assertOk();
        $this->assertSame(OrderStatus::Returned, $refused->fresh()->status);

        $this->handOverCash();
        $this->actingAs($this->client->user)->postJson('/api/settlements')->assertCreated()
            ->assertJson(['return_total' => '1.00', 'net_amount' => '47.00']); // 50 - 2 - 1
    }

    public function test_refused_order_can_be_redelivered(): void
    {
        $order = $this->orderWithCourier();
        $this->actingAs($this->staff(Role::Courier))->postJson("/api/deliveries/{$order->id}/refuse", ['reason' => 'no_answer'])->assertOk();
        $refusal = $order->refusals()->first();
        $this->actingAs($this->staff(Role::RefusalManager))->postJson('/api/refusals/receive', ['refusal_ids' => [$refusal->id]])->assertOk();
        $this->putJson("/api/refusals/{$refusal->id}", ['decision' => 'redelivery'])->assertOk();
        $this->assertSame(OrderStatus::InWarehouse, $order->fresh()->status);
        $this->assertNull($order->fresh()->courier_id);
    }

    public function test_size_change_recalculates_cost_and_is_saved_in_history(): void
    {
        $order = $this->orderWithCourier();
        $this->refuse($order);
        $this->actingAs($this->staff(Role::RefusalManager))
            ->putJson("/api/orders/{$order->id}/size", ['package_size_id' => $this->medium, 'reason' => 'Pesha 4 kg'])
            ->assertOk()->assertJson(['delivery_cost' => '3.00']);

        $audit = Audit::where('entity', 'Order')->where('entity_id', $order->id)->latest('id')->first();
        $this->assertEquals($this->small, $audit->old_values['package_size_id']);
        $this->assertEquals($this->medium, $audit->new_values['package_size_id']);
        $this->assertSame($this->staff(Role::RefusalManager)->id, $audit->user_id);
    }

    public function test_template_change_does_not_touch_old_orders(): void
    {
        $order = $this->orderWithCourier();
        $this->actingAs($this->staff(Role::Manager))->putJson("/api/price-templates/{$this->template->id}", [
            'name' => 'Standard', 'items' => [['package_size_id' => $this->small, 'zone_id' => $this->zone, 'delivery_price' => 9, 'return_price' => 4]],
        ])->assertOk();
        $this->assertSame('2.00', $order->fresh()->delivery_cost);
        $this->actingAs($this->client->user)->postJson('/api/orders', $this->orderData())->assertJson(['delivery_cost' => '9.00']);
    }

    public function test_profit_counts_transport_not_cod(): void
    {
        $this->deliver($this->orderWithCourier(['cod_amount' => 500]));
        $this->actingAs($this->staff(Role::Financier));
        $today = today()->toDateString();
        $this->postJson('/api/transactions', ['type' => 'income', 'category' => 'Paketim', 'amount' => 10, 'date' => $today])->assertCreated();
        $id = $this->postJson('/api/transactions', ['type' => 'expense', 'category' => 'Karburant', 'amount' => 4.5, 'date' => $today])->assertCreated()->json('id');
        $url = "/api/reports/profit?from={$today}&to={$today}";
        $this->getJson($url)->assertOk()->assertJsonPath('summary.profit', 7.5); // 2 + 10 - 4.5

        $this->deleteJson("/api/transactions/{$id}")->assertNoContent();
        $this->getJson($url)->assertJsonPath('summary.expenses', 0);
        $this->assertNotNull(Transaction::withTrashed()->find($id)); // mbetet në databazë
        $this->assertTrue(Audit::where(['entity' => 'Transaction', 'entity_id' => $id, 'action' => 'deleted'])->exists());
    }

    public function test_public_tracking_hides_personal_data(): void
    {
        $order = $this->orderWithCourier();
        $response = $this->getJson("/api/track/{$order->code}")->assertOk()->assertJsonPath('status', 'out_for_delivery');
        $this->assertStringNotContainsString('Arta', $response->getContent());
        $this->assertStringNotContainsString('044123456', $response->getContent());
        $this->getJson('/api/track/SP00000000')->assertNotFound();
    }

    public function test_support_ticket_conversation(): void
    {
        $id = $this->actingAs($this->client->user)->postJson('/api/tickets', ['subject' => 'Adresa', 'body' => 'Ndryshojeni'])->assertCreated()->json('id');
        $this->actingAs($this->other->user)->getJson("/api/tickets/{$id}")->assertNotFound();
        $this->actingAs($this->staff(Role::Support))->postJson("/api/tickets/{$id}/messages", ['body' => 'U krye'])->assertCreated();
        $this->getJson("/api/tickets/{$id}")->assertJsonPath('status', 'answered');
    }

    public function test_courier_earns_by_size_and_new_fee_does_not_change_the_past(): void
    {
        PackageSize::find($this->small)->update(['courier_fee' => 0.60]);
        PackageSize::find($this->medium)->update(['courier_fee' => 0.80]);
        $this->deliver($this->orderWithCourier(['cod_amount' => 50]));
        $this->deliver($this->orderWithCourier(['cod_amount' => 30, 'package_size_id' => $this->medium]));

        $today = today()->toDateString();
        $url = "/api/my-earnings?from={$today}&to={$today}";
        $this->getJson($url)->assertOk()->assertJsonPath('today.sales', 80)->assertJsonPath('today.earnings', 1.4)->assertJsonPath('days.0.delivered', 2);

        // Menaxheri e ndryshon tarifën; vlen vetëm për dorëzimet e reja
        $this->actingAs($this->staff(Role::Manager))
            ->putJson('/api/courier-fees', ['fees' => [['id' => $this->small, 'courier_fee' => 0.70]]])->assertOk();
        $this->actingAs($this->staff(Role::Courier))->getJson($url)->assertJsonPath('today.earnings', 1.4);
        $this->deliver($this->orderWithCourier());
        $this->getJson($url)->assertJsonPath('today.earnings', 2.1);

        // Korrieri nuk i ndryshon tarifat vetë
        $this->putJson('/api/courier-fees', ['fees' => [['id' => $this->small, 'courier_fee' => 9]]])->assertForbidden();
    }

    public function test_courier_pay_lowers_company_profit_and_is_paid_once(): void
    {
        PackageSize::find($this->small)->update(['courier_fee' => 0.60]);
        $this->deliver($this->orderWithCourier());
        $today = today()->toDateString();
        $courier = $this->staff(Role::Courier)->id;

        $this->actingAs($this->staff(Role::Financier));
        $this->getJson("/api/reports/profit?from={$today}&to={$today}")->assertJsonPath('summary.courier_cost', 0.6)->assertJsonPath('summary.profit', 1.4);
        $this->postJson('/api/courier-payouts', ['courier_id' => $courier])->assertCreated()->assertJson(['orders_count' => 1, 'amount' => '0.60']);
        $this->postJson('/api/courier-payouts', ['courier_id' => $courier])->assertUnprocessable();
    }

    public function test_courier_must_hand_over_refusals_before_new_packages(): void
    {
        $order = $this->orderWithCourier();
        $this->refuse($order);
        $refusal = $order->refusals()->first();
        $manager = $this->staff(Role::RefusalManager);

        $this->actingAs($this->staff(Role::Courier))->getJson('/api/deliveries')->assertJsonCount(1, 'refusals');
        $this->actingAs($manager)->putJson("/api/refusals/{$refusal->id}", ['decision' => 'return'])->assertUnprocessable();

        // Të nesërmen depoja nuk i jep pako të reja pa i dorëzuar refuzimet
        $this->travel(1)->days();
        $next = $this->actingAs($this->client->user)->postJson('/api/orders', $this->orderData())->json();
        $this->actingAs($this->staff(Role::Warehouse))->postJson('/api/warehouse/receive', ['code' => $next['code']])->assertOk();
        $load = ['courier_id' => $this->staff(Role::Courier)->id, 'order_ids' => [$next['id']]];
        $this->postJson('/api/warehouse/dispatch', $load)->assertUnprocessable();

        $this->actingAs($manager)->postJson('/api/refusals/receive', ['code' => $order->code])->assertOk();
        $this->actingAs($this->staff(Role::Courier))->getJson('/api/deliveries')->assertJsonCount(0, 'refusals');
        $this->actingAs($this->staff(Role::Warehouse))->postJson('/api/warehouse/dispatch', $load)->assertOk();
    }

    public function test_refusal_manager_sees_only_refused_packages(): void
    {
        $normal = $this->orderWithCourier();
        $refused = $this->orderWithCourier();
        $this->refuse($refused);

        $this->actingAs($this->staff(Role::RefusalManager));
        $this->getJson('/api/orders')->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $refused->id);
        $this->getJson("/api/orders/{$normal->id}")->assertNotFound();
        $this->putJson("/api/orders/{$normal->id}/size", ['package_size_id' => $this->medium, 'reason' => 'x'])->assertNotFound();
        $this->get('/porosite')->assertForbidden();
        $this->get('/refuzimet')->assertOk();
    }

    public function test_orders_can_be_filtered_by_settlement_state(): void
    {
        $this->deliver($this->orderWithCourier());
        $this->orderWithCourier(); // ende rrugës, nuk hyn te asnjë filtër
        $count = fn (string $state) => $this->actingAs($this->client->user)->getJson("/api/orders?settlement={$state}")->assertOk()->json('total');
        $this->assertSame([1, 0, 0], [$count('unsettled'), $count('pending'), $count('settled')]);

        $this->handOverCash();
        $id = $this->actingAs($this->client->user)->postJson('/api/settlements')->json('id');
        $this->assertSame([0, 1, 0], [$count('unsettled'), $count('pending'), $count('settled')]);

        $this->actingAs($this->staff(Role::Financier))->putJson("/api/settlements/{$id}", ['status' => 'paid', 'payment_method' => 'cash'])->assertOk();
        $this->assertSame([0, 0, 1], [$count('unsettled'), $count('pending'), $count('settled')]);
    }

    public function test_only_support_manager_and_admin_change_the_price(): void
    {
        $order = $this->orderWithCourier(['cod_amount' => 50]);
        $url = "/api/orders/{$order->id}/price";
        $price = ['cod_amount' => 45, 'delivery_cost' => 1.5, 'reason' => 'Zbritje'];

        foreach ([Role::Warehouse, Role::Financier, Role::RefusalManager, Role::Courier] as $role) {
            $this->actingAs($this->staff($role))->putJson($url, $price)->assertForbidden();
        }
        $this->actingAs($this->client->user)->putJson($url, $price)->assertForbidden();
        $this->actingAs($this->staff(Role::Support))->putJson($url, $price)->assertOk()->assertJson(['cod_amount' => '45.00', 'delivery_cost' => '1.50']);
        $this->assertStringContainsString('Zbritje', $order->events()->get()->last()->note);

        // Pas dorëzimit ndryshon vetëm transporti
        $this->deliver($order);
        $this->actingAs($this->staff(Role::Manager))->putJson($url, [...$price, 'cod_amount' => 40])->assertUnprocessable();
        $this->putJson($url, [...$price, 'delivery_cost' => 2])->assertOk();
    }

    public function test_labels_print_together_but_only_own_orders(): void
    {
        $mine = [$this->orderWithCourier(), $this->orderWithCourier()];
        $foreign = $this->actingAs($this->other->user)->postJson('/api/orders', $this->orderData())->json();
        $ids = "{$mine[0]->id},{$mine[1]->id},{$foreign['id']}";

        $this->actingAs($this->client->user)->get("/etiketat?ids={$ids}")->assertOk()
            ->assertSee($mine[0]->code)->assertSee($mine[1]->code)->assertDontSee($foreign['code']);
        $this->get('/etiketat')->assertNotFound();
    }

    public function test_client_can_be_moved_to_another_template(): void
    {
        $partner = PriceTemplate::create(['name' => 'Partner']);
        $partner->items()->create(['package_size_id' => $this->small, 'zone_id' => $this->zone, 'delivery_price' => 1.2, 'return_price' => 0.6]);
        $old = $this->orderWithCourier();

        $url = "/api/price-templates/{$partner->id}/clients";
        $this->actingAs($this->staff(Role::Support))->putJson($url, ['client_ids' => [$this->client->id]])->assertForbidden();
        $this->actingAs($this->staff(Role::Manager))->putJson($url, ['client_ids' => [$this->client->id]])->assertOk();

        $this->actingAs($this->client->fresh()->user)->postJson('/api/orders', $this->orderData())->assertJson(['delivery_cost' => '1.20']);
        $this->assertSame('2.00', $old->fresh()->delivery_cost);
        $this->assertSame($this->template->id, $this->other->fresh()->price_template_id);
    }

    public function test_overview_counts_delivery_rate_and_cities(): void
    {
        foreach (['Prishtinë', 'prishtina', 'Pejë', 'Atlantidë'] as $i => $city) {
            $order = $this->orderWithCourier(['recipient_city' => $city]);
            $i === 2 ? $this->refuse($order) : $this->deliver($order);
        }
        $url = '/api/overview?from='.today()->toDateString().'&to='.today()->toDateString();

        $this->actingAs($this->client->user)->getJson($url)->assertOk()
            ->assertJson(['delivered' => 3, 'refused' => 1, 'delivery_rate' => 75, 'clients' => null])
            ->assertJsonPath('cities.list.0.name', 'Prishtinë')->assertJsonPath('cities.list.0.total', 2)->assertJsonPath('cities.other', 1);
        $this->actingAs($this->other->user)->getJson($url)->assertJson(['total' => 0, 'delivery_rate' => null]);
        $this->actingAs($this->staff(Role::Admin))->getJson($url)->assertJsonPath('clients.0.rate', 75);
        $this->actingAs($this->staff(Role::Courier))->getJson($url)->assertForbidden();
    }
}
