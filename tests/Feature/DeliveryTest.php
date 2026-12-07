<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LaundryOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_deliveries_page_lists_order_deliveries(): void
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654321',
            'address' => '42 Main Street, Barangay Uno, Cebu City, Cebu',
        ]);

        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);

        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'scheduled',
            'delivery_address' => '42 Main Street, Barangay Uno, Cebu City, Cebu',
        ]);

        $this->get('/deliveries')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('deliveries/Index')
                ->has('deliveries.data', 1)
                ->where('deliveries.data.0.order.customer.name', 'Test Customer')
                ->where('deliveries.data.0.order.customer.phone', '9987654321')
                ->where('deliveries.data.0.delivery_address', '42 Main Street, Barangay Uno, Cebu City, Cebu')
                ->where('deliveries.data.0.delivery_status', 'scheduled')
                ->where('summary.totalDeliveries', 1)
                ->where('summary.scheduled', 1));
    }

    public function test_delivery_search_and_status_filter_use_database_records(): void
    {
        $customer = Customer::create([
            'name' => 'Another Customer',
            'phone' => '9987654329',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'completed',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'delivered',
        ]);

        $this->get('/deliveries?search=Another&status=delivered')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->has('deliveries.data', 1)
                ->where('deliveries.data.0.order.customer.name', 'Another Customer')
                ->where('filters.search', 'Another')
                ->where('filters.status', 'delivered')
                ->where('summary.totalDeliveries', 1)
                ->where('summary.delivered', 1));

        $this->get('/deliveries?search=%23'.$order->id)
            ->assertInertia(fn ($page) => $page
                ->has('deliveries.data', 1)
                ->where('deliveries.data.0.laundry_order_id', $order->id));
    }

    public function test_rescheduling_a_delivery_persists_date_and_updates_order_status(): void
    {
        $customer = Customer::create([
            'name' => 'Reschedule Customer',
            'phone' => '9987654330',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'scheduled',
        ]);
        $newDate = now()->addDays(5)->toDateString();

        $this->from('/deliveries')->patch("/deliveries/{$delivery->id}", [
            'delivery_date' => $newDate,
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_date' => \Carbon\Carbon::parse($newDate)->startOfDay()->toDateTimeString(),
            'delivery_status' => 'rescheduled',
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'processing',
        ]);

        $this->from('/deliveries')->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'unassigned',
        ])->assertSessionHasErrors('delivery_status');
    }

    public function test_deliveries_are_sorted_by_date_newest_first(): void
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654327',
            'address' => 'N/A',
        ]);
        $olderOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);
        $newerOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDays(3)->toDateString(),
            'total_amount' => 100,
        ]);

        Delivery::create([
            'laundry_order_id' => $olderOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'scheduled',
            'created_at' => now()->subDay(),
        ]);
        Delivery::create([
            'laundry_order_id' => $newerOrder->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'scheduled',
            'created_at' => now(),
        ]);

        $this->get('/deliveries')
            ->assertInertia(fn ($page) => $page
                ->where('deliveries.data.0.laundry_order_id', $newerOrder->id)
                ->where('deliveries.data.1.laundry_order_id', $olderOrder->id));
    }

    public function test_delivering_an_order_marks_it_paid_and_completed(): void
    {
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654322',
            'address' => 'N/A',
        ]);

        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);

        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'scheduled',
        ]);

        $this->from('/deliveries')
            ->patch("/deliveries/{$delivery->id}", [
                'delivery_status' => 'rescheduled',
            ])
            ->assertRedirect('/deliveries');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'rescheduled',
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'processing',
        ]);

        $this->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'scheduled',
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'pending',
        ]);

        $this->from('/deliveries')
            ->patch("/deliveries/{$delivery->id}", [
                'delivery_status' => 'in_transit',
            ])
            ->assertRedirect('/deliveries')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'in_transit',
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'processing',
            'payment_status' => 'Unpaid',
        ]);

        $this->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'delivered',
        ])->assertRedirect('/deliveries')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
        ]);
        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('orders.data.0.delivery.delivery_status', 'delivered')
                ->where('orders.data.0.payment_status', 'Paid')
                ->where('orders.data.0.status', 'completed'));
    }

    public function test_delivering_a_paid_order_marks_it_completed(): void
    {
        $customer = Customer::create([
            'name' => 'Paid Customer',
            'phone' => '9987654324',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->from('/deliveries')->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'delivered',
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
        ]);
    }

    public function test_cancelling_a_delivery_cancels_and_refunds_its_order(): void
    {
        $customer = Customer::create([
            'name' => 'Refund Customer',
            'phone' => '9987654325',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->from('/deliveries')->patch("/deliveries/{$delivery->id}", [
            'delivery_status' => 'cancelled',
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'cancelled',
            'delivered_at' => null,
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'payment_status' => 'Refunded',
        ]);
    }

    public function test_delivery_can_be_scheduled_for_an_order_without_a_delivery(): void
    {
        $customer = Customer::create([
            'name' => 'Schedule Customer',
            'phone' => '9987654326',
            'address' => '12 Customer Street, Cebu City',
        ]);
        $pickupDate = now()->addDay()->toDateString();
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => $pickupDate,
            'total_amount' => 300,
        ]);

        $this->get('/deliveries/create')
            ->assertInertia(fn ($page) => $page
                ->component('deliveries/Create')
                ->where('orders.0.id', $order->id)
                ->where('orders.0.customer.name', 'Schedule Customer'));

        $this->from('/deliveries')->post('/deliveries', [
            'laundry_order_id' => $order->id,
        ])->assertRedirect('/deliveries')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('deliveries', [
            'laundry_order_id' => $order->id,
            'delivery_date' => \Carbon\Carbon::parse($pickupDate)->addDays(2)->startOfDay()->toDateTimeString(),
            'delivery_status' => 'scheduled',
            'delivery_address' => '12 Customer Street, Cebu City',
        ]);

        $this->get('/deliveries/create')
            ->assertInertia(fn ($page) => $page->where('orders', []));
    }

    public function test_delivery_can_be_updated_and_deleted_without_deleting_its_order(): void
    {
        $customer = Customer::create([
            'name' => 'Edit Delivery Customer',
            'phone' => '9987654328',
            'address' => 'Original delivery address',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'scheduled',
            'delivery_address' => 'Original delivery address',
        ]);
        $newDate = now()->addDays(4)->toDateString();

        $this->from('/deliveries')->patch("/deliveries/{$delivery->id}", [
            'delivery_date' => $newDate,
            'delivery_status' => 'in_transit',
            'delivery_address' => 'Updated delivery address',
        ])->assertRedirect('/deliveries');

        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_date' => \Carbon\Carbon::parse($newDate)->startOfDay()->toDateTimeString(),
            'delivery_status' => 'in_transit',
            'delivery_address' => 'Updated delivery address',
        ]);

        $this->from('/deliveries')->delete("/deliveries/{$delivery->id}")
            ->assertRedirect('/deliveries')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('deliveries', ['id' => $delivery->id]);
        $this->assertDatabaseHas('laundry_orders', ['id' => $order->id]);
    }

    public function test_delivery_create_update_and_delete_pages_are_separate(): void
    {
        $customer = Customer::create([
            'name' => 'Separate Page Customer',
            'phone' => '9987654323',
            'address' => '10 Example Street',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'scheduled',
            'delivery_address' => '10 Example Street',
        ]);

        $this->get('/deliveries/create')
            ->assertInertia(fn ($page) => $page->component('deliveries/Create'));
        $this->get("/deliveries/{$delivery->id}/edit")
            ->assertInertia(fn ($page) => $page->component('deliveries/Update'));
        $this->get("/deliveries/{$delivery->id}/delete")
            ->assertInertia(fn ($page) => $page->component('deliveries/Delete'));
    }
}
