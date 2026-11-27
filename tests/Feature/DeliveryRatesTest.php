<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Support\DeliveryRates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DeliveryRatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_lists_configured_cities_and_the_other_city_option(): void
    {
        $this->setDeliveryRates();
        $product = $this->createProduct();

        $this->withSession(['cart' => [$product->id => $this->cartItem($product)]])
            ->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Karachi — PKR 120')
            ->assertSee('Lahore — PKR 180')
            ->assertSee('Other city');
    }

    public function test_checkout_uses_the_selected_city_delivery_fee(): void
    {
        $this->setDeliveryRates();
        $product = $this->createProduct();

        $response = $this->withSession(['cart' => [$product->id => $this->cartItem($product)]])
            ->post(route('checkout.store'), $this->checkoutData('Karachi'));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('order.success', $order->order_number));
        $this->assertSame(12000, $order->shipping_paisa);
        $this->assertSame('Karachi', $order->city);
        $this->assertEquals(1120, (float) $order->total);
    }

    public function test_other_city_uses_the_fallback_fee_and_keeps_the_entered_city(): void
    {
        $this->setDeliveryRates();
        $product = $this->createProduct();

        $response = $this->withSession(['cart' => [$product->id => $this->cartItem($product)]])
            ->post(route('checkout.store'), $this->checkoutData(DeliveryRates::OTHER_CITY_TOKEN, 'Faisalabad'));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('order.success', $order->order_number));
        $this->assertSame(35000, $order->shipping_paisa);
        $this->assertSame('Faisalabad', $order->city);
        $this->assertEquals(1350, (float) $order->total);
    }

    public function test_api_orders_apply_city_specific_delivery_rates(): void
    {
        $this->setDeliveryRates();
        $product = $this->createProduct();

        $this->postJson('/api/orders', [
            'customer_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '03001234567',
            'address' => '123 Example Road, Block 1',
            'city' => 'Karachi',
            'payment_method' => 'cod',
            'items' => [['product_id' => $product->external_id, 'quantity' => 1]],
        ])
            ->assertCreated()
            ->assertJsonPath('subtotal', 1000)
            ->assertJsonPath('shipping', 120)
            ->assertJsonPath('total', 1120);

        $order = Order::firstOrFail();
        $this->assertSame(12000, $order->shipping_paisa);
        $this->assertEquals(1120, (float) $order->total);
    }

    public function test_checkout_rejects_a_city_without_a_configured_rule(): void
    {
        $this->setDeliveryRates();
        $product = $this->createProduct();

        $this->withSession(['cart' => [$product->id => $this->cartItem($product)]])
            ->from(route('checkout.index'))
            ->post(route('checkout.store'), $this->checkoutData('Unlisted City'))
            ->assertSessionHasErrors('city');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_admin_can_manage_city_delivery_rates_and_the_fallback(): void
    {
        $admin = User::create([
            'name' => 'Delivery Admin',
            'email' => 'delivery-admin@example.test',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('City-specific rates');

        $this->post(route('admin.settings.update'), [
            'other_delivery_fee' => 350,
            'free_shipping_threshold' => 10000,
            'delivery_rules' => [
                ['city' => 'Karachi', 'fee' => 120],
                ['city' => 'Lahore', 'fee' => 180],
            ],
        ])
            ->assertRedirect();

        $this->assertSame(350, DeliveryRates::otherFee());
        $this->assertSame([
            ['city' => 'Karachi', 'fee' => 120],
            ['city' => 'Lahore', 'fee' => 180],
        ], DeliveryRates::cityRules());
    }

    private function setDeliveryRates(): void
    {
        Setting::set('delivery_rules', json_encode([
            ['city' => 'Karachi', 'fee' => 120],
            ['city' => 'Lahore', 'fee' => 180],
        ], JSON_THROW_ON_ERROR));
        Setting::set('other_delivery_fee', '350');
        Setting::set('free_shipping_threshold', '10000');
    }

    private function createProduct(): Product
    {
        return Product::create([
            'external_id' => 401,
            'slug' => 'delivery-rate-test-product',
            'name' => 'Delivery rate test product',
            'price' => 0,
            'price_paisa' => 100000,
            'image_url' => '/images/product.png',
            'category' => 'test',
            'is_active' => true,
        ]);
    }

    private function cartItem(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->display_price,
            'original_price' => $product->original_price,
            'image' => $product->display_image,
            'quantity' => 1,
        ];
    }

    private function checkoutData(string $city, ?string $otherCity = null): array
    {
        return [
            'customer_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '03001234567',
            'address' => '123 Example Road, Block 1',
            'city' => $city,
            'other_city' => $otherCity,
            'payment_method' => 'cod',
        ];
    }
}
