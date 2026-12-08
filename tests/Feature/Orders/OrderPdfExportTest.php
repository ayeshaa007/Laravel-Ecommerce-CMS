<?php

namespace Tests\Feature\Orders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Rbac;
use Tests\Feature\Rbac\RbacTestCase;

class OrderPdfExportTest extends RbacTestCase
{
    public function test_authorized_staff_can_download_the_invoice_pdf(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $order = $this->makeOrder(User::factory()->create());
        $this->makeOrderItem($order, $this->makeProduct('Invoice Product'));

        $response = $this->actingAs($admin)->get(route('order.invoice', $order->id));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload("invoice-{$order->id}.pdf");

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_authorized_staff_can_download_the_packing_slip_pdf(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $order = $this->makeOrder(User::factory()->create());
        $this->makeOrderItem($order, $this->makeProduct('Packing Product'));

        $response = $this->actingAs($admin)->get(route('order.packing.slip', $order->id));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertDownload("packing-slip-{$order->id}.pdf");

        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_order_manager_can_download_both_pdfs(): void
    {
        $manager = $this->staff(Rbac::ORDER_MANAGER);
        $order = $this->makeOrder(User::factory()->create());
        $this->makeOrderItem($order, $this->makeProduct());

        $this->actingAs($manager)
            ->get(route('order.invoice', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($manager)
            ->get(route('order.packing.slip', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_unauthorized_roles_cannot_download_pdfs(): void
    {
        $catalog = $this->staff(Rbac::CATALOG_MANAGER);
        $order = $this->makeOrder(User::factory()->create());
        $this->makeOrderItem($order, $this->makeProduct());

        $this->actingAs($catalog)
            ->get(route('order.invoice', $order->id))
            ->assertForbidden();

        $this->actingAs($catalog)
            ->get(route('order.packing.slip', $order->id))
            ->assertForbidden();
    }

    public function test_guests_are_redirected_to_login_instead_of_receiving_pdfs(): void
    {
        $order = $this->makeOrder(User::factory()->create());

        $this->get(route('order.invoice', $order->id))
            ->assertRedirect(route('login.form'));

        $this->get(route('order.packing.slip', $order->id))
            ->assertRedirect(route('login.form'));
    }

    public function test_archived_orders_can_still_be_exported(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $order = $this->makeOrder(User::factory()->create());
        $this->makeOrderItem($order, $this->makeProduct());

        $order->archived_at = now();
        $order->save();

        $this->actingAs($admin)
            ->get(route('order.invoice', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('order.packing.slip', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_historical_order_with_soft_deleted_customer_and_product_renders_safely(): void
    {
        $admin = $this->staff(Rbac::SUPER_ADMIN);
        $customer = User::factory()->create([
            'name' => 'Archived Customer',
            'email' => 'archived.customer@example.com',
        ]);

        $order = $this->makeOrder($customer);
        $product = $this->makeProduct('Discontinued Product');
        $this->makeOrderItem($order, $product);

        $customer->delete();
        $product->delete();

        $this->actingAs($admin)
            ->get(route('order.invoice', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($admin)
            ->get(route('order.packing.slip', $order->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $invoiceHtml = view('admin.pdf.invoice', [
            'order' => $order->fresh(),
        ])->render();

        $this->assertStringContainsString('Archived Customer', $invoiceHtml);
        $this->assertStringContainsString('archived.customer@example.com', $invoiceHtml);
        $this->assertStringContainsString('Product no longer available', $invoiceHtml);

        $slipHtml = view('admin.pdf.packing-slip', [
            'order' => $order->fresh(),
        ])->render();

        $this->assertStringContainsString('Archived Customer', $slipHtml);
        $this->assertStringContainsString('Product no longer available', $slipHtml);
    }

    public function test_invoice_uses_recorded_line_prices_and_handles_empty_orders(): void
    {
        $order = $this->makeOrder(User::factory()->create());
        $product = $this->makeProduct('Priced Product');
        $this->makeOrderItem($order, $product, 3);

        $html = view('admin.pdf.invoice', ['order' => $order->fresh()])->render();

        $this->assertStringContainsString('Priced Product', $html);
        $this->assertStringContainsString('$25.00', $html);
        $this->assertStringContainsString('$75.00', $html);

        $emptyOrder = $this->makeOrder(User::factory()->create());

        $emptyHtml = view('admin.pdf.invoice', ['order' => $emptyOrder->fresh()])->render();

        $this->assertStringContainsString('No items recorded for this order.', $emptyHtml);
    }

    private function staff(string $role): User
    {
        $user = User::factory()->admin()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeProduct(string $name = 'Test Product'): Product
    {
        $category = new Category();
        $category->name = 'PDF Test Category';
        $category->description = 'Test category';
        $category->save();

        $product = new Product();
        $product->name = $name;
        $product->description = 'Test description';
        $product->price = 25.00;
        $product->quantity = 10;
        $product->category_id = $category->id;
        $product->save();

        return $product;
    }

    private function makeOrder(User $customer): Order
    {
        $order = new Order();
        $order->user_id = $customer->id;
        $order->customer_name = $customer->name;
        $order->customer_email = $customer->email;
        $order->status = 'pending';
        $order->total_amount = 25.00;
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
