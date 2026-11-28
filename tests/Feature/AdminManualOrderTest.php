<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Permission;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManualOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_records_manual_sale_and_completed_sale_counts_toward_revenue(): void
    {
        $admin = $this->createAdminWithPermissions(['orders.view', 'orders.create']);
        $product = $this->createProduct();

        $this->actingAs($admin)
            ->get(route('admin.orders.create'))
            ->assertOk()
            ->assertSee('Record a manual sale')
            ->assertSee('WhatsApp');

        $response = $this->post(route('admin.orders.store'), [
            'customer_name' => 'WhatsApp Customer',
            'phone' => '03001234567',
            'email' => 'customer@example.test',
            'address' => 'Pickup',
            'city' => 'Karachi',
            'sales_channel' => 'whatsapp',
            'payment_method' => 'easypaisa',
            'shipping' => '100.25',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'unit_price' => '1200.25',
            ]],
        ]);

        $order = Order::firstOrFail();
        $response->assertRedirect(route('admin.orders.show', $order));
        $this->assertSame('completed', $order->status);
        $this->assertSame('whatsapp', $order->sales_channel);
        $this->assertSame(240050, $order->subtotal_paisa);
        $this->assertSame(10025, $order->shipping_paisa);
        $this->assertEquals(2500.75, (float) $order->total);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price_paisa' => 120025,
            'line_total_paisa' => 240050,
        ]);

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('WhatsApp sale')
            ->assertSee('Rs. 2,500.75');
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('2,500.75');
    }

    public function test_manual_sale_rejects_inactive_products_without_creating_an_order(): void
    {
        $admin = $this->createAdminWithPermissions(['orders.view', 'orders.create']);
        $product = $this->createProduct(['is_active' => false]);

        $this->actingAs($admin)
            ->from(route('admin.orders.create'))
            ->post(route('admin.orders.store'), [
                'customer_name' => 'Inactive Product Customer',
                'phone' => '03001234567',
                'address' => 'Pickup',
                'city' => 'Karachi',
                'sales_channel' => 'whatsapp',
                'payment_method' => 'cash',
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'unit_price' => 1000,
                ]],
            ])
            ->assertSessionHasErrors('items.0.product_id');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_only_users_with_manual_sale_permission_can_open_the_entry_form(): void
    {
        $admin = $this->createAdminWithPermissions(['orders.view']);

        $this->actingAs($admin)->get(route('admin.orders.create'))->assertForbidden();
    }

    private function createAdminWithPermissions(array $names): User
    {
        User::create([
            'name' => 'System Admin',
            'email' => uniqid('system-admin-', true) . '@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $user = User::create([
            'name' => 'Orders Admin',
            'email' => uniqid('orders-admin-', true) . '@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);

        foreach ($names as $name) {
            $permission = Permission::create([
                'name' => $name,
                'label' => $name,
                'module' => 'Orders',
                'is_active' => true,
            ]);
            $user->permissions()->attach($permission);
        }

        return $user;
    }

    private function createProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'external_id' => random_int(10000, 99999),
            'slug' => uniqid('manual-order-product-'),
            'name' => 'Manual sale product',
            'price' => 1250,
            'price_paisa' => 125000,
            'image_url' => '/images/product.png',
            'category' => 'test',
            'is_active' => true,
        ], $overrides));
    }
}
