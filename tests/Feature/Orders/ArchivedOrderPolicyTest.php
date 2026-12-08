<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Support\Rbac;
use Tests\Feature\Rbac\RbacTestCase;

class ArchivedOrderPolicyTest extends RbacTestCase
{
    public function test_archiving_a_pending_order_restocks_once_and_logs_order_archived(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();
        $product = $this->makeProduct(quantity: 10);
        $order = $this->makeOrder($customer, 'pending', 50.00);
        $this->makeOrderItem($order, $product, 2);

        $this->actingAs($admin)
            ->post(route('order.delete', $order->id))
            ->assertRedirect(route('order.list'))
            ->assertSessionHas('success');

        $this->assertSame(12, $product->fresh()->quantity);
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->archived_at);

        $movement = StockMovement::where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('reason', 'order_archived')
            ->sole();

        $this->assertSame(2, $movement->quantity_delta);
        $this->assertSame(12, $movement->quantity_after);

        // A second archive attempt must not restock again.
        $this->actingAs($admin)
            ->post(route('order.delete', $order->id))
            ->assertRedirect(route('order.list'))
            ->assertSessionHas('error');

        $this->assertSame(12, $product->fresh()->quantity);
        $this->assertSame(1, StockMovement::where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('reason', 'order_archived')
            ->count());
    }

    public function test_archiving_a_processing_order_restocks_inventory(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $product = $this->makeProduct(quantity: 5);
        $order = $this->makeOrder(User::factory()->create(), 'processing', 40.00);
        $this->makeOrderItem($order, $product, 3);

        $this->actingAs($admin)->post(route('order.delete', $order->id));

        $this->assertSame(8, $product->fresh()->quantity);
        $this->assertDatabaseHas('stock_movements', [
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'reason' => 'order_archived',
            'quantity_delta' => 3,
        ]);
    }

    public function test_archiving_a_shipped_order_does_not_restock_inventory(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $product = $this->makeProduct(quantity: 7);
        $order = $this->makeOrder(User::factory()->create(), 'shipped', 60.00);
        $this->makeOrderItem($order, $product, 2);

        $this->actingAs($admin)->post(route('order.delete', $order->id));

        $this->assertSame(7, $product->fresh()->quantity);
        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->archived_at);
        $this->assertSame(0, StockMovement::where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->where('reason', 'order_archived')
            ->count());
    }

    public function test_archiving_a_delivered_order_does_not_change_stock(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $product = $this->makeProduct(quantity: 4);
        $order = $this->makeOrder(User::factory()->create(), 'delivered', 80.00);
        $this->makeOrderItem($order, $product, 1);

        $this->actingAs($admin)->post(route('order.delete', $order->id));

        $this->assertSame(4, $product->fresh()->quantity);
        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->archived_at);
    }

    public function test_archived_orders_cannot_change_status_through_the_controller(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $order = $this->makeOrder(User::factory()->create(), 'pending', 25.00);
        $order->archived_at = now();
        $order->save();

        $this->actingAs($admin)
            ->post(route('order.status.update', $order->id), ['status' => 'processing'])
            ->assertSessionHas('error');

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_archived_orders_cannot_be_mutated_at_the_model_level(): void
    {
        $order = $this->makeOrder(User::factory()->create(), 'pending', 25.00);
        $order->archived_at = now();
        $order->save();

        $this->expectException(\DomainException::class);

        $order->status = 'cancelled';
        $order->save();
    }

    public function test_archived_orders_listing_shows_only_archived_orders_with_original_status(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create(['name' => 'Archived Customer']);

        $active = $this->makeOrder($customer, 'pending', 25.00);
        $archived = $this->makeOrder($customer, 'processing', 45.00);
        $archived->archived_at = now()->subDay();
        $archived->save();

        $this->actingAs($admin)
            ->get(route('order.archived'))
            ->assertOk()
            ->assertSee('Archived Orders')
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$archived->id]);
    }

    public function test_archived_orders_listing_requires_orders_view_permission(): void
    {
        $catalog = $this->staff(Rbac::CATALOG_MANAGER);

        $this->actingAs($catalog)
            ->get(route('order.archived'))
            ->assertForbidden();
    }

    public function test_analytics_revenue_counts_only_delivered_orders_including_archived_delivered(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();

        $this->makeOrder($customer, 'delivered', 100.00);
        $this->makeArchivedOrder($customer, 'delivered', 50.00);
        $this->makeOrder($customer, 'pending', 30.00);
        $this->makeArchivedOrder($customer, 'processing', 20.00);
        $this->makeOrder($customer, 'cancelled', 40.00);
        $this->makeArchivedOrder($customer, 'shipped', 10.00);

        $this->actingAs($admin)
            ->get(route('analytics.index', ['preset' => 'today']))
            ->assertOk()
            ->assertViewHas('revenue', fn ($revenue) => (float) $revenue === 150.0)
            ->assertViewHas('deliveredOrderCount', 2)
            ->assertViewHas('aov', fn ($aov) => (float) $aov === 75.0)
            ->assertViewHas('pendingFulfillment', 1);
    }

    public function test_analytics_series_uses_delivered_orders_only(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();

        $this->makeOrder($customer, 'delivered', 100.00);
        $this->makeArchivedOrder($customer, 'delivered', 50.00);
        $this->makeOrder($customer, 'pending', 30.00);
        $this->makeArchivedOrder($customer, 'shipped', 10.00);

        $response = $this->actingAs($admin)
            ->get(route('analytics.series', ['preset' => 'today']))
            ->assertOk();

        $today = collect($response->json())
            ->firstWhere('date', now()->toDateString());

        $this->assertNotNull($today);
        $this->assertSame(150.0, (float) $today['revenue']);
        $this->assertSame(2, (int) $today['orders']);
    }

    public function test_pending_fulfillment_respects_the_date_range_and_excludes_archived_orders(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();

        $this->makeOrder($customer, 'pending', 25.00);

        $old = $this->makeOrder($customer, 'pending', 25.00);
        $old->created_at = now()->subDays(10);
        $old->save();

        $this->makeArchivedOrder($customer, 'pending', 25.00);

        $this->actingAs($admin)
            ->get(route('analytics.index', ['preset' => '7d']))
            ->assertOk()
            ->assertViewHas('pendingFulfillment', 1);
    }

    public function test_admin_customer_total_spent_uses_delivered_orders_only(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();

        $this->makeOrder($customer, 'delivered', 100.00);
        $this->makeArchivedOrder($customer, 'delivered', 50.00);
        $this->makeOrder($customer, 'pending', 30.00);
        $this->makeArchivedOrder($customer, 'pending', 20.00);
        $this->makeOrder($customer, 'cancelled', 40.00);

        $this->actingAs($admin)
            ->get(route('user.show', $customer->id))
            ->assertOk()
            ->assertViewHas('totalSpent', fn ($total) => (float) $total === 150.0);
    }

    public function test_orders_csv_identifies_archived_orders_and_archive_date(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();

        $active = $this->makeOrder($customer, 'pending', 25.00);
        $archived = $this->makeArchivedOrder($customer, 'delivered', 50.00);

        $response = $this->actingAs($admin)
            ->get(route('orders.export.csv'))
            ->assertOk();

        $lines = array_map(
            fn ($line) => str_getcsv(trim($line)),
            array_filter(explode("\n", trim($response->streamedContent())))
        );

        $header = $lines[0];
        $this->assertContains('Archived', $header);
        $this->assertContains('Archived At', $header);

        $rows = collect(array_slice($lines, 1))->keyBy(fn ($row) => (int) $row[0]);

        $this->assertSame('No', $rows[$active->id][7]);
        $this->assertSame('', $rows[$active->id][8]);

        $this->assertSame('Yes', $rows[$archived->id][7]);
        $this->assertSame(
            $archived->fresh()->archived_at->format('Y-m-d H:i:s'),
            $rows[$archived->id][8]
        );
    }

    private function staff(string $role): User
    {
        $user = User::factory()->admin()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeProduct(int $quantity = 10): Product
    {
        $category = new Category();
        $category->name = 'Archived Policy Category';
        $category->description = 'Test category';
        $category->save();

        $product = new Product();
        $product->name = 'Archived Policy Product';
        $product->description = 'Test product';
        $product->price = 25.00;
        $product->quantity = $quantity;
        $product->category_id = $category->id;
        $product->save();

        return $product;
    }

    private function makeOrder(User $customer, string $status, float $total): Order
    {
        $order = new Order();
        $order->user_id = $customer->id;
        $order->customer_name = $customer->name;
        $order->customer_email = $customer->email;
        $order->status = $status;
        $order->total_amount = $total;
        $order->save();

        return $order;
    }

    private function makeArchivedOrder(User $customer, string $status, float $total): Order
    {
        $order = $this->makeOrder($customer, $status, $total);
        $order->archived_at = now();
        $order->save();

        return $order;
    }

    private function makeOrderItem(Order $order, Product $product, int $quantity = 1): OrderItem
    {
        $item = new OrderItem();
        $item->order_id = $order->id;
        $item->product_id = $product->id;
        $item->quantity = $quantity;
        $item->price = $product->price;
        $item->save();

        return $item;
    }
}
