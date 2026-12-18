<?php

namespace Tests\Feature;

use App\Models\Dish;
use App\Models\DishHourlyInventory;
use App\Models\Order;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\InventoryService;
use Database\Seeders\FoodPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HourlyInventoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodPlatformSeeder::class);
    }

    public function test_seeder_creates_three_days_of_hourly_inventory_and_store_settings(): void
    {
        $this->assertGreaterThan(0, StoreSetting::count());
        $this->assertSame(10, StoreSetting::getInt('open_hour'));
        $this->assertSame(22, StoreSetting::getInt('close_hour'));

        $dishCount = Dish::count();
        $expectedSlots = $dishCount * 13 * 3; // 10..22 = 13 hours x 3 days
        $this->assertSame($expectedSlots, DishHourlyInventory::count());
        $this->assertGreaterThanOrEqual(10, Order::count());
        $this->assertTrue(Order::where('stock_deducted', true)->exists());
    }

    public function test_checkout_deducts_hourly_stock_and_cancel_restores_once(): void
    {
        $slot = app(InventoryService::class)->getDefaultSlot();
        $dish = Dish::where('slug', 'miso-glazed-salmon-bowl')->firstOrFail();

        $inv = DishHourlyInventory::where('dish_id', $dish->id)
            ->whereDate('inventory_date', $slot['date'])
            ->where('hour', $slot['hour'])
            ->firstOrFail();

        $beforeSold = $inv->sold_quantity;

        $this->postJson(route('cart.add', $dish), ['quantity' => 2])->assertOk();

        $this->post(route('checkout.store'), [
            'customer_name' => 'Stock Tester',
            'customer_email' => 'stock@example.com',
            'customer_phone' => '555-9999',
            'fulfillment_type' => 'pickup',
            'scheduled_date' => $slot['date'],
            'scheduled_hour' => $slot['hour'],
            'payment_method' => 'card_demo',
        ])->assertRedirect();

        $inv->refresh();
        $this->assertSame($beforeSold + 2, $inv->sold_quantity);

        $order = Order::where('customer_email', 'stock@example.com')->firstOrFail();
        $this->assertTrue($order->stock_deducted);

        $admin = User::where('email', 'admin@savora.test')->firstOrFail();

        // Cancel order -> restores stock
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertRedirect();

        $inv->refresh();
        $order->refresh();
        $this->assertSame($beforeSold, $inv->sold_quantity);
        $this->assertFalse($order->stock_deducted);

        // Cancelling again must be idempotent (no double restore)
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertRedirect();

        $inv->refresh();
        $this->assertSame($beforeSold, $inv->sold_quantity);
    }

    public function test_cannot_add_or_checkout_sold_out_dish_for_selected_hour(): void
    {
        $slot = app(InventoryService::class)->getDefaultSlot();
        $soldOutDish = Dish::where('slug', 'espresso-mascarpone-tiramisu-jar')->firstOrFail();

        $this->postJson(route('cart.add', $soldOutDish), ['quantity' => 1])
            ->assertStatus(422)
            ->assertJsonFragment(['message' => "{$soldOutDish->name} is sold out for ".DishHourlyInventory::formatHourWindow($slot['hour']).'.']);
    }

    public function test_inventory_and_menu_api_return_live_stock(): void
    {
        $slot = app(InventoryService::class)->getDefaultSlot();

        $this->getJson(route('api.inventory', ['date' => $slot['date'], 'hour' => $slot['hour']]))
            ->assertOk()
            ->assertJsonPath('slot.date', $slot['date'])
            ->assertJsonPath('slot.hour', $slot['hour'])
            ->assertJsonStructure(['slot', 'stock', 'cart', 'updated_at']);

        $this->getJson(route('api.menu', ['category' => 'wood-fired-pizza']))
            ->assertOk()
            ->assertJsonPath('count', 2)
            ->assertJsonStructure(['slot', 'count', 'dishes', 'cart', 'categories']);
    }

    public function test_order_status_json_enforces_authorization(): void
    {
        $this->getJson('/orders/SAV-10415/status')->assertForbidden();

        $this->post(route('orders.track.lookup'), [
            'order_number' => 'SAV-10415',
            'customer_email' => 'maya.lin@example.com',
        ])->assertRedirect('/orders/SAV-10415');

        $this->getJson('/orders/SAV-10415/status')
            ->assertOk()
            ->assertJsonPath('order_number', 'SAV-10415')
            ->assertJsonPath('status', 'preparing');
    }

    public function test_admin_can_adjust_hourly_inventory_and_dynamic_store_settings(): void
    {
        $admin = User::where('email', 'admin@savora.test')->firstOrFail();
        $slot = app(InventoryService::class)->getDefaultSlot();
        $dish = Dish::firstOrFail();

        $inv = DishHourlyInventory::where('dish_id', $dish->id)
            ->whereDate('inventory_date', $slot['date'])
            ->where('hour', $slot['hour'])
            ->firstOrFail();
        $initialBefore = $inv->initial_quantity;

        $this->actingAs($admin)
            ->patchJson(route('admin.inventory.slot'), [
                'dish_id' => $dish->id,
                'inventory_date' => $slot['date'],
                'hour' => $slot['hour'],
                'delta' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('slot.initial_quantity', $initialBefore + 5);

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'store_name' => 'Savora Live',
                'store_subtitle' => 'HOURLY KITCHEN',
                'tagline' => 'Fresh hourly batches.',
                'kitchen_address' => '42 Chef Way',
                'hero_badge_open' => 'Open right now',
                'hero_badge_closed' => 'Closed now',
                'announcement_enabled' => '1',
                'announcement_text' => 'New dinner batch live!',
                'open_hour' => 9,
                'close_hour' => 23,
                'low_stock_default' => 4,
                'auto_poll_seconds' => 15,
                'delivery_fee' => '4.99',
                'free_delivery_threshold' => '40.00',
                'tax_rate_percent' => 10,
            ])
            ->assertRedirect();

        $this->assertSame('Savora Live', StoreSetting::getValue('store_name'));
        $this->assertSame(499, StoreSetting::getInt('delivery_fee_cents'));
        $this->assertSame(4000, StoreSetting::getInt('free_delivery_threshold_cents'));
        $this->assertSame(10, StoreSetting::getInt('tax_rate_percent'));

        $this->get('/')
            ->assertOk()
            ->assertSee('Savora Live')
            ->assertSee('New dinner batch live!');
    }

    public function test_admin_can_manage_categories_and_promos(): void
    {
        $admin = User::where('email', 'admin@savora.test')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Seasonal Soups',
                'icon' => '🍜',
                'description' => 'Warm broths crafted daily.',
                'sort_order' => 10,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('categories', ['name' => 'Seasonal Soups']);

        $this->actingAs($admin)
            ->post(route('admin.promos.store'), [
                'code' => 'HOUR10',
                'description' => '10% off any order',
                'discount_type' => 'percent',
                'discount_value' => 10,
                'min_order' => 0,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('promo_codes', ['code' => 'HOUR10']);
        $this->get('/')->assertOk()->assertSee('HOUR10');
    }
}
