<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Support\Facades\Schema;
use Tests\Feature\Rbac\RbacTestCase;

class ArchiveBehaviorTest extends RbacTestCase
{
    public function test_required_archive_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumn('products', 'low_stock_threshold'));
        $this->assertTrue(Schema::hasColumn('products', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('categories', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('users', 'deleted_at'));
        $this->assertTrue(Schema::hasColumn('orders', 'archived_at'));
    }

    public function test_low_stock_threshold_defaults_to_five(): void
    {
        $product = $this->makeProduct($this->makeCategory());

        $this->assertSame(5, (int) $product->fresh()->low_stock_threshold);
    }

    public function test_product_destroy_soft_deletes_instead_of_removing_the_row(): void
    {
        $product = $this->makeProduct($this->makeCategory());

        Product::destroy($product->id);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertNull(Product::find($product->id));
        $this->assertNotNull(Product::withTrashed()->find($product->id));
    }

    public function test_category_destroy_soft_deletes_instead_of_removing_the_row(): void
    {
        $category = $this->makeCategory();

        Category::destroy($category->id);

        $this->assertSoftDeleted('categories', ['id' => $category->id]);
        $this->assertNull(Category::find($category->id));
    }

    public function test_customer_mass_delete_is_soft_delete(): void
    {
        $customer = User::factory()->create(['role' => 'user']);

        User::where('role', 'user')->where('id', $customer->id)->delete();

        $this->assertSoftDeleted('users', ['id' => $customer->id]);
        $this->assertNull(User::find($customer->id));
    }

    public function test_staff_user_delete_is_soft_delete(): void
    {
        $admin = User::factory()->admin()->create();

        $admin->delete();

        $this->assertSoftDeleted('users', ['id' => $admin->id]);
        $this->assertNull(User::find($admin->id));
    }

    public function test_archived_orders_leave_the_active_scope_but_remain_stored(): void
    {
        $customer = User::factory()->create();
        $active = $this->makeOrder($customer);
        $archived = $this->makeOrder($customer);

        $archived->archived_at = now();
        $archived->save();

        $this->assertSame(2, Order::count());
        $this->assertSame(1, Order::active()->count());
        $this->assertTrue($active->fresh()->is_archived === false);
        $this->assertTrue($archived->fresh()->is_archived === true);
    }

    public function test_delete_order_action_archives_and_keeps_the_row(): void
    {
        $admin = User::factory()->admin()->create();
        $admin->assignRole(Rbac::SUPER_ADMIN);

        $customer = User::factory()->create();
        $order = $this->makeOrder($customer);

        $this->actingAs($admin)
            ->post(route('order.delete', $order->id))
            ->assertRedirect(route('order.list'));

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertNotNull($order->fresh()->archived_at);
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
        $product->price = 10.00;
        $product->quantity = 20;
        $product->category_id = $category->id;
        $product->save();

        return $product;
    }

    private function makeOrder(User $customer): Order
    {
        $order = new Order();
        $order->user_id = $customer->id;
        $order->status = 'pending';
        $order->total_amount = 25.00;
        $order->save();

        return $order;
    }
}
