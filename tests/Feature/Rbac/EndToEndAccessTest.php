<?php

namespace Tests\Feature\Rbac;

use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Rbac;

class EndToEndAccessTest extends RbacTestCase
{
    public function test_super_admin_can_reach_every_authorized_section(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);

        foreach ([
            'dashboard.admin',
            'product.list',
            'product.add.form',
            'category.list',
            'category.add.form',
            'order.list',
            'user.list',
            'audit.log',
            'analytics.index',
            'orders.export.csv',
            'inventory.export.csv',
        ] as $name) {
            $this->actingAs($admin)->get(route($name))->assertOk();
        }

        $order = $this->makeOrder(User::factory()->create());

        // PDF export is installed; authorized staff receive a real PDF.
        $this->actingAs($admin)
            ->get(route('order.invoice', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('order.packing.slip', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_catalog_manager_can_use_catalog_and_inventory_but_not_orders_or_customers(): void
    {
        $catalog = $this->staff(Rbac::CATALOG_MANAGER);

        foreach ([
            'dashboard.admin',
            'product.list',
            'product.add.form',
            'category.list',
            'category.add.form',
            'inventory.export.csv',
        ] as $name) {
            $this->actingAs($catalog)->get(route($name))->assertOk();
        }

        $category = $this->makeCategory();
        $order = $this->makeOrder(User::factory()->create());
        $customer = User::factory()->create();

        foreach ([
            route('order.list'),
            route('order.items.list', $order->id),
            route('order.invoice', $order->id),
            route('order.packing.slip', $order->id),
            route('user.list'),
            route('user.show', $customer->id),
            route('audit.log'),
            route('analytics.index'),
            route('analytics.series'),
            route('orders.export.csv'),
        ] as $url) {
            $this->actingAs($catalog)->get($url)->assertForbidden();
        }

        $this->actingAs($catalog)
            ->post(route('order.status.update', $order->id), ['status' => 'processing'])
            ->assertForbidden();

        $this->actingAs($catalog)
            ->post(route('order.delete', $order->id))
            ->assertForbidden();

        $this->actingAs($catalog)
            ->delete(route('user.delete', $customer->id))
            ->assertForbidden();

        $this->actingAs($catalog)
            ->delete(route('category.delete', $category->id))
            ->assertForbidden();

        $product = $this->makeProduct($category);

        $this->actingAs($catalog)
            ->delete(route('product.delete', $product->id))
            ->assertForbidden();
    }

    public function test_catalog_manager_can_create_and_edit_catalog_records(): void
    {
        $catalog = $this->staff(Rbac::CATALOG_MANAGER);

        $this->actingAs($catalog)->post(route('category.add'), [
            'name' => 'Catalog Created Category',
            'description' => 'Created by catalog manager',
        ])->assertRedirect(route('category.list'));

        $category = Category::where('name', 'Catalog Created Category')->firstOrFail();

        $this->actingAs($catalog)->get(route('category.edit.form', $category->id))->assertOk();

        $this->actingAs($catalog)->post(route('category.edit', $category->id), [
            'name' => 'Catalog Edited Category',
            'description' => 'Edited by catalog manager',
        ])->assertRedirect(route('category.list'));

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'name' => 'Catalog Edited Category']);

        $this->actingAs($catalog)->post(route('product.add'), [
            'name' => 'Catalog Created Product',
            'description' => 'Created by catalog manager',
            'price' => 19.99,
            'quantity' => 7,
            'category_id' => $category->id,
        ])->assertRedirect(route('product.list'));

        $product = Product::where('name', 'Catalog Created Product')->firstOrFail();

        $this->actingAs($catalog)->get(route('product.edit.form', $product->id))->assertOk();

        $this->actingAs($catalog)->post(route('product.edit', $product->id), [
            'name' => 'Catalog Edited Product',
            'description' => 'Edited by catalog manager',
            'price' => 21.50,
            'quantity' => 9,
            'category_id' => $category->id,
        ])->assertRedirect(route('product.list'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Catalog Edited Product',
            'quantity' => 9,
        ]);
    }

    public function test_order_manager_can_manage_orders_and_customers_but_not_catalog_or_audit(): void
    {
        $orderManager = $this->staff(Rbac::ORDER_MANAGER);
        $order = $this->makeOrder(User::factory()->create());
        $customer = User::factory()->create();

        foreach ([
            'dashboard.admin',
            'order.list',
            'user.list',
            'analytics.index',
            'orders.export.csv',
            'product.list',
        ] as $name) {
            $this->actingAs($orderManager)->get(route($name))->assertOk();
        }

        $this->actingAs($orderManager)
            ->post(route('order.status.update', $order->id), ['status' => 'processing'])
            ->assertRedirect();

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'processing']);

        foreach ([
            route('product.add.form'),
            route('category.list'),
            route('audit.log'),
            route('inventory.export.csv'),
        ] as $url) {
            $this->actingAs($orderManager)->get($url)->assertForbidden();
        }

        $this->actingAs($orderManager)
            ->delete(route('user.delete', $customer->id))
            ->assertForbidden();

        $this->actingAs($orderManager)
            ->post(route('order.delete', $order->id))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login_and_see_no_business_data(): void
    {
        $product = $this->makeProduct($this->makeCategory(), 'Secret Catalog Product');

        foreach ([
            'dashboard.admin',
            'product.list',
            'category.list',
            'order.list',
            'user.list',
            'audit.log',
            'analytics.index',
            'orders.export.csv',
            'inventory.export.csv',
        ] as $name) {
            $this->get(route($name))
                ->assertRedirect(route('login.form'))
                ->assertDontSee($product->name);
        }

        $this->get(route('admin.pending-access'))
            ->assertRedirect(route('login.form'));
    }

    public function test_archived_orders_are_hidden_from_admin_lists_and_counts_but_kept_for_customers(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();

        $active = $this->makeOrder($customer);
        $archived = $this->makeOrder($customer);
        $archived->archived_at = now();
        $archived->save();

        $this->actingAs($admin)
            ->get(route('order.list'))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->all() === [$active->id]);

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertViewHas('orderCount', 1)
            ->assertViewHas('recentOrders', fn ($orders) => $orders->pluck('id')->all() === [$active->id]);

        $this->actingAs($customer)
            ->get(route('order.page'))
            ->assertOk()
            ->assertViewHas('orders', fn ($orders) => $orders->pluck('id')->contains($archived->id)
                && $orders->pluck('id')->contains($active->id));

        $this->assertDatabaseHas('orders', ['id' => $archived->id]);
    }

    public function test_soft_deleted_records_are_excluded_from_normal_listings(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);

        $category = $this->makeCategory('Visible Category');
        $deletedCategory = $this->makeCategory('Deleted Category');

        $visibleProduct = $this->makeProduct($category, 'Visible Product');
        $deletedProduct = $this->makeProduct($category, 'Deleted Product');
        $deletedProduct->delete();
        $deletedCategory->delete();

        $visibleCustomer = User::factory()->create(['name' => 'Visible Customer']);
        $deletedCustomer = User::factory()->create(['name' => 'Deleted Customer']);
        $deletedCustomer->delete();

        $this->actingAs($admin)
            ->get(route('product.list'))
            ->assertOk()
            ->assertSee($visibleProduct->name)
            ->assertDontSee($deletedProduct->name);

        $this->actingAs($admin)
            ->get(route('category.list'))
            ->assertOk()
            ->assertSee($category->name)
            ->assertDontSee($deletedCategory->name);

        $this->actingAs($admin)
            ->get(route('user.list'))
            ->assertOk()
            ->assertSee($visibleCustomer->name)
            ->assertDontSee($deletedCustomer->name);

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertViewHas('productCount', 1)
            ->assertViewHas('categoryCount', 1)
            ->assertViewHas('userCount', 1);
    }

    public function test_order_history_still_renders_when_the_product_is_soft_deleted(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();
        $product = $this->makeProduct($this->makeCategory());
        $order = $this->makeOrder($customer);
        $item = $this->makeOrderItem($order, $product);

        $product->delete();

        $this->actingAs($admin)
            ->get(route('order.items.list', $order->id))
            ->assertOk()
            ->assertSee('Product no longer available');

        $this->actingAs($customer)
            ->get(route('order.items', $order->id))
            ->assertOk()
            ->assertSee('Product no longer available');

        $this->assertDatabaseHas('order_items', ['id' => $item->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id]);
    }

    public function test_order_list_and_dashboard_survive_a_soft_deleted_customer(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create(['name' => 'Gone Customer']);
        $this->makeOrder($customer, ['customer_name' => null, 'customer_email' => null]);

        $customer->delete();

        $this->actingAs($admin)
            ->get(route('order.list'))
            ->assertOk()
            ->assertSee('Deleted customer');

        $this->actingAs($admin)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertSee('Deleted customer');
    }

    public function test_cart_page_handles_a_soft_deleted_product(): void
    {
        $customer = User::factory()->create();
        $product = $this->makeProduct($this->makeCategory());

        $cart = new Cart();
        $cart->user_id = $customer->id;
        $cart->product_id = $product->id;
        $cart->quantity = 1;
        $cart->save();

        $product->delete();

        $this->actingAs($customer)
            ->get(route('cart.page'))
            ->assertOk()
            ->assertSee('Product no longer available');

        $this->actingAs($customer)
            ->get(route('checkout.page'))
            ->assertRedirect(route('cart.page'));
    }

    public function test_product_pages_survive_a_soft_deleted_category(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create();
        $category = $this->makeCategory('Soon Deleted Category');
        $product = $this->makeProduct($category, 'Orphaned But Visible Product');

        $category->delete();

        $this->actingAs($admin)
            ->get(route('product.list'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Uncategorized');

        $this->actingAs($customer)
            ->get(route('product.page'))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Uncategorized');

        $this->actingAs($customer)
            ->get(route('product.show', $product->id))
            ->assertOk()
            ->assertSee($product->name)
            ->assertSee('Uncategorized');
    }

    public function test_product_create_button_is_hidden_when_the_role_cannot_create_products(): void
    {
        $orderManager = $this->staff(Rbac::ORDER_MANAGER);
        $catalog = $this->staff(Rbac::CATALOG_MANAGER);

        $this->actingAs($orderManager)
            ->get(route('product.list'))
            ->assertOk()
            ->assertDontSee('+ Add Product');

        $this->actingAs($catalog)
            ->get(route('product.list'))
            ->assertOk()
            ->assertSee('+ Add Product');
    }

    public function test_catalog_dashboard_does_not_leak_order_or_customer_data(): void
    {
        $catalog = $this->staff(Rbac::CATALOG_MANAGER);
        $customer = User::factory()->create(['name' => 'Leaky Customer Name']);
        $this->makeOrder($customer);

        $this->actingAs($catalog)
            ->get(route('dashboard.admin'))
            ->assertOk()
            ->assertDontSee('Leaky Customer Name')
            ->assertDontSee($customer->email);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->admin()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeCategory(string $name = 'Test Category'): Category
    {
        $category = new Category();
        $category->name = $name;
        $category->description = 'Test description';
        $category->save();

        return $category;
    }

    private function makeProduct(Category $category, string $name = 'Test Product'): Product
    {
        $product = new Product();
        $product->name = $name;
        $product->description = 'Test description';
        $product->price = 25.00;
        $product->quantity = 10;
        $product->category_id = $category->id;
        $product->save();

        return $product;
    }

    private function makeOrder(User $customer, array $attributes = []): Order
    {
        $order = new Order();
        $order->user_id = $customer->id;
        $order->customer_name = array_key_exists('customer_name', $attributes)
            ? $attributes['customer_name']
            : $customer->name;
        $order->customer_email = array_key_exists('customer_email', $attributes)
            ? $attributes['customer_email']
            : $customer->email;
        $order->status = 'pending';
        $order->total_amount = 25.00;
        $order->save();

        return $order;
    }

    private function makeOrderItem(Order $order, Product $product): OrderItem
    {
        $item = new OrderItem();
        $item->order_id = $order->id;
        $item->product_id = $product->id;
        $item->quantity = 1;
        $item->price = $product->price;
        $item->save();

        return $item;
    }
}
