<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\ServiceType;
use App\Models\LaundryOrder;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaundryOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_order_form_loads_available_service_types(): void
    {
        ServiceType::create([
            'name' => 'Dry Clean',
            'price_per_kg' => 120,
        ]);
        ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        ServiceType::create([
            'name' => 'Iron Only',
            'price_per_kg' => 30,
        ]);
        ServiceType::create([
            'name' => 'Wash, Dry, Fold',
            'price_per_kg' => 45,
        ]);

        $this->get('/create-order')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Create')
                ->has('serviceTypes', 2)
                ->where('serviceTypes.0.name', 'Dry Clean')
                ->where('serviceTypes.1.name', 'Wash')
                ->where('today', now()->toDateString())
                ->where('maxPickupDate', now()->endOfYear()->toDateString()));
    }

    public function test_new_orders_reject_service_types_outside_wash_and_dry_clean(): void
    {
        $service = ServiceType::create([
            'name' => 'Iron Only',
            'price_per_kg' => 30,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '1',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors('items.0.service_type_id');

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_customer_lookup_returns_the_saved_name_and_address(): void
    {
        Customer::create([
            'name' => 'Returning Customer',
            'phone' => '9936063268',
            'address' => '42 Main Street, Barangay Uno, Cebu City, Cebu',
        ]);

        $this->getJson('/customers/lookup?contact_number=%2B63%20%28993%29%20606-3268')
            ->assertOk()
            ->assertJsonPath('customer.name', 'Returning Customer')
            ->assertJsonPath('customer.address', '42 Main Street, Barangay Uno, Cebu City, Cebu');
    }

    public function test_order_can_be_viewed_and_edited(): void
    {
        $serviceType = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654321',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 150,
        ]);
        $order->orderDetails()->create([
            'service_type_id' => $serviceType->id,
            'weight' => 3,
            'subtotal' => 150,
        ]);
        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'scheduled',
            'delivery_address' => 'Original delivery location',
        ]);

        $this->get("/orders/{$order->id}/edit")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Update')
                ->where('order.customer.name', 'Test Customer')
                ->where('minPickupDate', now()->startOfYear()->toDateString())
                ->where('maxPickupDate', now()->endOfYear()->toDateString())
                ->where('order.delivery.delivery_address', 'Original delivery location'));

        $pickupDate = now()->addDays(5)->toDateString();
        $newAddress = '  25 New Street, Barangay Two, Cebu City, Cebu  ';
        $this->patch("/orders/{$order->id}", [
            'customer_name' => 'Updated Customer',
            'contact_number' => '09987654321',
            'address' => $newAddress,
            'pickup_date' => $pickupDate,
            'status' => 'processing',
            'payment_method' => 'Cash',
            'payment_status' => 'Unpaid',
            'items' => [
                [
                    'service_type_id' => (string) $serviceType->id,
                    'weight_kg' => '4',
                ],
            ],
        ])->assertRedirect('/orders-list')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'id' => $customer->id,
            'name' => 'Updated Customer',
            'phone' => '9987654321',
            'address' => 'N/A',
        ]);
        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'pending',
            'payment_method' => 'Cash',
            'pickup_date' => Carbon::parse($pickupDate)->startOfDay()->toDateTimeString(),
            'total_amount' => 200,
        ]);
        $this->assertDatabaseHas('order_details', [
            'laundry_order_id' => $order->id,
            'service_type_id' => $serviceType->id,
            'weight' => 4,
            'subtotal' => 200,
        ]);
        $this->assertDatabaseHas('deliveries', [
            'laundry_order_id' => $order->id,
            'delivery_date' => Carbon::parse($pickupDate)->addDays(2)->startOfDay()->toDateTimeString(),
            'delivery_status' => 'scheduled',
            'delivery_address' => '25 New Street, Barangay Two, Cebu City, Cebu',
        ]);

        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('orders.data.0.payment_method', 'Cash')
                ->where('orders.data.0.payment_status', 'Unpaid')
                ->where('orders.data.0.delivery.delivery_address', '25 New Street, Barangay Two, Cebu City, Cebu'));
    }

    public function test_editing_a_delivered_order_keeps_it_paid_and_completed(): void
    {
        $serviceType = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654323',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);
        $order->orderDetails()->create([
            'service_type_id' => $serviceType->id,
            'weight' => 2,
            'subtotal' => 100,
        ]);
        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'delivered',
        ]);

        $this->patch("/orders/{$order->id}", [
            'customer_name' => 'Test Customer',
            'contact_number' => '9987654323',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'status' => 'processing',
            'payment_status' => 'Unpaid',
            'items' => [
                [
                    'service_type_id' => (string) $serviceType->id,
                    'weight_kg' => '2',
                ],
            ],
        ])->assertRedirect('/orders-list');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
        ]);
    }

    public function test_cancelling_an_order_cancels_its_delivery_and_refunds_payment(): void
    {
        $serviceType = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Cancel Customer',
            'phone' => '9987654326',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);
        $order->orderDetails()->create([
            'service_type_id' => $serviceType->id,
            'weight' => 2,
            'subtotal' => 100,
        ]);
        $delivery = Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(2)->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->patch("/orders/{$order->id}", [
            'customer_name' => 'Cancel Customer',
            'contact_number' => '9987654326',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'status' => 'cancelled',
            'payment_status' => 'Paid',
            'items' => [
                [
                    'service_type_id' => (string) $serviceType->id,
                    'weight_kg' => '2',
                ],
            ],
        ])->assertRedirect('/orders-list');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'payment_status' => 'Refunded',
        ]);
        $this->assertDatabaseHas('deliveries', [
            'id' => $delivery->id,
            'delivery_status' => 'cancelled',
            'delivered_at' => null,
        ]);
    }

    public function test_order_can_be_archived_viewed_and_restored(): void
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
        Delivery::create([
            'laundry_order_id' => $order->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'scheduled',
        ]);

        $this->delete("/orders/{$order->id}")
            ->assertRedirect('/orders-list')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('laundry_orders', ['id' => $order->id]);
        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('orders.total', 0));
        $this->get('/orders-archived')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Archived')
                ->where('orders.total', 1)
                ->where('orders.data.0.id', $order->id)
                ->where('orders.data.0.customer.address', 'N/A'));
        $this->get('/deliveries')
            ->assertInertia(fn ($page) => $page
                ->component('deliveries/Index')
                ->where('deliveries.total', 0));

        $this->post("/orders/{$order->id}/restore")
            ->assertRedirect('/orders-list')
            ->assertSessionHas('success');

        $this->post("/orders/{$order->id}/restore")
            ->assertRedirect('/orders-list')
            ->assertSessionHas('success');

        $this->assertNotSoftDeleted('laundry_orders', ['id' => $order->id]);
        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('orders.total', 1));
        $this->get('/orders-archived')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Archived')
                ->where('orders.total', 0));
    }

    public function test_archived_orders_older_than_one_month_are_permanently_deleted(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654322',
            'address' => 'N/A',
        ]);
        $expiredOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 50,
        ]);
        $expiredOrder->orderDetails()->create([
            'service_type_id' => $service->id,
            'weight' => 1,
            'subtotal' => 50,
        ]);
        $expiredDelivery = Delivery::create([
            'laundry_order_id' => $expiredOrder->id,
            'delivery_date' => now()->addDays(3)->toDateString(),
            'delivery_status' => 'scheduled',
        ]);
        $recentOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);

        $expiredOrder->delete();
        $recentOrder->delete();
        LaundryOrder::withTrashed()
            ->whereKey($expiredOrder->id)
            ->update(['deleted_at' => now()->subMonthNoOverflow()->subMinute()]);

        $this->artisan('orders:purge-expired-archives')
            ->expectsOutput('Permanently deleted 1 expired archived order(s).')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('laundry_orders', ['id' => $expiredOrder->id]);
        $this->assertDatabaseMissing('order_details', ['laundry_order_id' => $expiredOrder->id]);
        $this->assertDatabaseMissing('deliveries', ['id' => $expiredDelivery->id]);
        $this->assertSoftDeleted('laundry_orders', ['id' => $recentOrder->id]);
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_order_submission_saves_customer_order_and_selected_service(): void
    {
        $service = ServiceType::create([
            'name' => '  Dry Clean  ',
            'price_per_kg' => 120,
        ]);

        $pickupDate = now()->addDay()->toDateString();

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '+63 (993) 606-3268',
            'address' => '  42 Main Street, Barangay Uno,  Cebu City, Cebu  ',
            'pickup_date' => $pickupDate,
            'payment_method' => 'GCash',
            'payment_status' => 'Paid',
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '5',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('customers', [
            'name' => 'Test Customer',
            'phone' => '9936063268',
            'address' => '42 Main Street, Barangay Uno, Cebu City, Cebu',
        ]);

        $this->assertDatabaseHas('service_types', [
            'id' => $service->id,
            'name' => 'Dry Clean',
        ]);

        $this->assertDatabaseHas('laundry_orders', [
            'status' => 'pending',
            'payment_method' => 'GCash',
            'payment_status' => 'Paid',
            'pickup_date' => Carbon::parse($pickupDate)->startOfDay()->toDateTimeString(),
            'express_service' => false,
            'express_fee' => 0,
            'total_amount' => 600,
        ]);
        $this->assertSame('600.00', LaundryOrder::firstOrFail()->grand_total);

        $this->assertDatabaseHas('order_details', [
            'service_type_id' => $service->id,
            'weight' => 5,
            'subtotal' => 600,
        ]);

        $this->assertDatabaseHas('deliveries', [
            'delivery_address' => '42 Main Street, Barangay Uno, Cebu City, Cebu',
            'delivery_date' => Carbon::parse($pickupDate)->addDays(2)->startOfDay()->toDateTimeString(),
            'delivery_status' => 'scheduled',
        ]);
    }

    public function test_payment_methods_are_limited_to_cash_and_gcash(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $orderDetails = [
            [
                'service_type_id' => (string) $service->id,
                'weight_kg' => '1',
            ],
        ];
        $orderData = [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'payment_method' => 'Bank Transfer',
            'payment_status' => 'Unpaid',
            'items' => $orderDetails,
        ];

        $this->from('/create-order')->post('/orders', $orderData)
            ->assertRedirect('/create-order')
            ->assertSessionHasErrors('payment_method');

        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 50,
        ]);
        $order->orderDetails()->create([
            'service_type_id' => $service->id,
            'weight' => 1,
            'subtotal' => 50,
        ]);

        $this->from("/orders/{$order->id}/edit")->patch("/orders/{$order->id}", [
            'customer_name' => 'Test Customer',
            'contact_number' => '9936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'status' => 'pending',
            'payment_method' => 'Bank Transfer',
            'payment_status' => 'Unpaid',
            'items' => $orderDetails,
        ])->assertRedirect("/orders/{$order->id}/edit")
            ->assertSessionHasErrors('payment_method');
    }

    public function test_past_pickup_dates_are_rejected(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->subDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '1',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors('pickup_date');

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_future_year_pickup_dates_are_rejected_when_creating_orders(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addYear()->startOfYear()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '1',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors('pickup_date');

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_future_year_pickup_dates_are_rejected_when_editing_orders(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654321',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 50,
        ]);

        $this->from("/orders/{$order->id}/edit")->patch("/orders/{$order->id}", [
            'customer_name' => 'Test Customer',
            'contact_number' => '9987654321',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addYear()->startOfYear()->toDateString(),
            'status' => 'pending',
            'payment_status' => 'Unpaid',
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '1',
                ],
            ],
        ])->assertRedirect("/orders/{$order->id}/edit")
            ->assertSessionHasErrors('pickup_date');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'pickup_date' => Carbon::parse(now()->addDay()->toDateString())->startOfDay()->toDateTimeString(),
        ]);
    }

    public function test_previous_year_pickup_dates_are_rejected_when_editing_orders(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $customer = Customer::create([
            'name' => 'Test Customer',
            'phone' => '9987654321',
            'address' => 'N/A',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 50,
        ]);

        $this->from("/orders/{$order->id}/edit")->patch("/orders/{$order->id}", [
            'customer_name' => 'Test Customer',
            'contact_number' => '9987654321',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->startOfYear()->subDay()->toDateString(),
            'status' => 'pending',
            'payment_status' => 'Unpaid',
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '1',
                ],
            ],
        ])->assertRedirect("/orders/{$order->id}/edit")
            ->assertSessionHasErrors('pickup_date');

        $this->assertDatabaseHas('laundry_orders', [
            'id' => $order->id,
            'pickup_date' => Carbon::parse(now()->addDay()->toDateString())->startOfDay()->toDateTimeString(),
        ]);
    }

    public function test_order_submission_requires_a_non_empty_address(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'address' => '   ',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '1',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors('address');

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_new_order_updates_the_name_shown_for_all_orders_with_the_same_phone(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $order = [
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '2',
                ],
            ],
        ];

        $this->post('/orders', [
            'customer_name' => 'First Name',
            'address' => '10 First Street, Barangay One, City, Province',
        ] + $order)->assertRedirect();
        $this->travel(1)->seconds();
        $this->post('/orders', [
            'customer_name' => '  uPDATEd   nAME  ',
            'address' => '20 Second Street, Barangay Two, City, Province',
        ] + $order)->assertRedirect();

        $this->assertDatabaseCount('customers', 1);
        $this->assertDatabaseHas('customers', [
            'phone' => '9936063268',
            'name' => 'Updated Name',
            'address' => '20 Second Street, Barangay Two, City, Province',
        ]);
        $orders = LaundryOrder::query()->orderBy('id')->get();
        $this->assertDatabaseHas('deliveries', [
            'laundry_order_id' => $orders[0]->id,
            'delivery_address' => '10 First Street, Barangay One, City, Province',
        ]);
        $this->assertDatabaseHas('deliveries', [
            'laundry_order_id' => $orders[1]->id,
            'delivery_address' => '20 Second Street, Barangay Two, City, Province',
        ]);

        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->has('orders.data', 2)
                ->where('orders.total', 2)
                ->where('orders.data.0.customer.name', 'Updated Name')
                ->where('orders.data.0.customer.phone', '9936063268')
                ->where('orders.data.0.delivery.delivery_address', '20 Second Street, Barangay Two, City, Province')
                ->where('orders.data.1.customer.name', 'Updated Name'));
    }

    public function test_order_amount_above_database_limit_is_rejected_with_a_validation_message(): void
    {
        $service = ServiceType::create([
            'name' => 'Dry Clean',
            'price_per_kg' => 120,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '900000',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors([
                'items.0.weight_kg' => 'This order amount is too high to be valid. Please enter a realistic laundry weight.',
            ]);

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_impossibly_large_weight_is_rejected_before_order_creation(): void
    {
        $service = ServiceType::create([
            'name' => 'Dry Clean',
            'price_per_kg' => 120,
        ]);

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Test Customer',
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => now()->addDay()->toDateString(),
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '3.6e47',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHasErrors([
                'items.0.weight_kg' => 'That weight is too large to be a valid laundry order.',
            ]);

        $this->assertDatabaseCount('laundry_orders', 0);
    }

    public function test_express_orders_add_the_fee_and_use_the_express_delivery_schedule(): void
    {
        $service = ServiceType::create([
            'name' => 'Wash',
            'price_per_kg' => 50,
        ]);
        $pickupDate = now()->addDay()->toDateString();

        $this->from('/create-order')->post('/orders', [
            'customer_name' => 'Express Customer',
            'contact_number' => '09936063268',
            'address' => '1 Example Street, Barangay Uno, City, Province',
            'pickup_date' => $pickupDate,
            'express_service' => true,
            'items' => [
                [
                    'service_type_id' => (string) $service->id,
                    'weight_kg' => '2',
                ],
            ],
        ])->assertRedirect('/create-order')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('laundry_orders', [
            'express_service' => true,
            'express_fee' => 150,
            'total_amount' => 250,
        ]);

        $this->assertDatabaseHas('deliveries', [
            'delivery_date' => Carbon::parse($pickupDate)->addDay()->startOfDay()->toDateTimeString(),
        ]);
    }

    public function test_guests_can_open_login_and_registration_pages(): void
    {
        $this->post('/logout')->assertRedirect('/');

        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
    }

    public function test_laundry_create_update_and_delete_pages_are_separate(): void
    {
        $customer = Customer::create([
            'name' => 'Separate Page Customer',
            'phone' => '9987654320',
            'address' => '10 Example Street',
        ]);
        $order = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 100,
        ]);

        $this->get('/create-order')
            ->assertInertia(fn ($page) => $page->component('laundry/Create'));
        $this->get("/orders/{$order->id}/update")
            ->assertInertia(fn ($page) => $page->component('laundry/Update'));
        $this->get("/orders/{$order->id}/delete")
            ->assertInertia(fn ($page) => $page->component('laundry/Delete'));
    }
}
