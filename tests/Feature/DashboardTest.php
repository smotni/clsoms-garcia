<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\LaundryOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_guests_can_view_the_homepage_but_need_login_for_business_pages(): void
    {
        $this->get('/')->assertInertia(fn ($page) => $page->component('welcome'));
        $this->get('/orders-list')->assertRedirect('/login');
        $this->get('/create-order')->assertRedirect('/login');
        $this->get('/deliveries')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_view_the_homepage(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/')->assertInertia(fn ($page) => $page->component('welcome'));
    }

    public function test_authenticated_users_can_visit_the_dashboard()
    {
        $this->actingAs($user = User::factory()->create());

        $this->get('/dashboard')->assertOk();
    }

    public function test_dashboard_displays_live_order_and_delivery_summary_counts(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'name' => 'Dashboard Customer',
            'phone' => '9987654328',
            'address' => 'N/A',
        ]);
        $pendingOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 120,
        ]);
        $inTransitOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'processing',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 80,
        ]);
        $completedOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'completed',
            'payment_status' => 'Paid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 300,
        ]);
        $cancelledOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'cancelled',
            'payment_status' => 'Refunded',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 500,
        ]);
        $archivedOrder = LaundryOrder::create([
            'customer_id' => $customer->id,
            'status' => 'pending',
            'payment_status' => 'Unpaid',
            'pickup_date' => now()->addDay()->toDateString(),
            'total_amount' => 900,
        ]);
        $archivedOrder->delete();

        Delivery::create([
            'laundry_order_id' => $inTransitOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'in_transit',
        ]);
        Delivery::create([
            'laundry_order_id' => $completedOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'delivered',
        ]);
        Delivery::create([
            'laundry_order_id' => $cancelledOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'in_transit',
        ]);
        Delivery::create([
            'laundry_order_id' => $archivedOrder->id,
            'delivery_date' => now()->addDay()->toDateString(),
            'delivery_status' => 'in_transit',
        ]);

        $this->get('/dashboard')
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('orders.total', 4)
                ->where('orders.data.0.id', $cancelledOrder->id)
                ->where('summary.totalActiveOrders', 2)
                ->where('summary.pendingOrders', 1)
                ->where('summary.revenueCollected', 300)
                ->where('summary.inTransitDeliveries', 1));

        $this->get('/orders-list')
            ->assertInertia(fn ($page) => $page
                ->component('laundry/Index')
                ->where('summary.totalActiveOrders', 2)
                ->where('summary.pendingOrders', 1)
                ->where('summary.revenueCollected', 300)
                ->where('summary.inTransitDeliveries', 1));
    }

    public function test_dashboard_order_history_is_paginated_from_newest_to_oldest(): void
    {
        $this->actingAs(User::factory()->create());
        $customer = Customer::create([
            'name' => 'History Customer',
            'phone' => '9987654329',
            'address' => 'N/A',
        ]);
        $orderIds = [];

        for ($daysAgo = 0; $daysAgo < 11; $daysAgo++) {
            $order = LaundryOrder::create([
                'customer_id' => $customer->id,
                'status' => 'pending',
                'pickup_date' => now()->addDay()->toDateString(),
                'total_amount' => 100,
            ]);
            $order->forceFill(['created_at' => now()->subDays($daysAgo)])->save();
            $orderIds[] = $order->id;
        }

        $this->get('/dashboard')
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('orders.total', 11)
                ->where('orders.last_page', 2)
                ->has('orders.data', 10)
                ->where('orders.data.0.id', $orderIds[0]));

        $this->get('/dashboard?page=2')
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('orders.current_page', 2)
                ->where('orders.data.0.id', $orderIds[10]));
    }
}
