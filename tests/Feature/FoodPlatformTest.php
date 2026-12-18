<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\FoodPlatformSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoodPlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(FoodPlatformSeeder::class);
    }

    public function test_storefront_displays_dishes_and_supports_filtering(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Miso Glazed Salmon Bowl')
            ->assertSee('Hot Honey Soppressata Pie');

        $this->get('/?category=wood-fired-pizza')
            ->assertOk()
            ->assertSee('Hot Honey Soppressata Pie')
            ->assertDontSee('Savora Double Smash Burger');

        $this->get('/?search=Tiramisu')
            ->assertOk()
            ->assertSee('Espresso Mascarpone Tiramisu Jar');

        $this->get('/?dietary=Vegan')
            ->assertOk()
            ->assertSee('Mediterranean Falafel Harvest')
            ->assertDontSee('Savora Double Smash Burger');
    }

    public function test_cart_add_promo_and_checkout_creates_order(): void
    {
        $dish = Dish::where('slug', 'miso-glazed-salmon-bowl')->firstOrFail();

        $this->postJson(route('cart.add', $dish), [
            'quantity' => 2,
            'notes' => 'Extra sesame',
        ])
            ->assertOk()
            ->assertJsonPath('cart.item_count', 2)
            ->assertJsonPath('cart.subtotal_cents', $dish->price_cents * 2);

        $this->post(route('cart.promo.apply'), ['code' => 'WELCOME15'])
            ->assertRedirect();

        $response = $this->post(route('checkout.store'), [
            'customer_name' => 'Jordan Lee',
            'customer_email' => 'jordan@example.com',
            'customer_phone' => '555-0102',
            'fulfillment_type' => 'delivery',
            'delivery_address' => '456 Oak Lane, Austin, TX',
            'delivery_notes' => 'Ring doorbell',
            'payment_method' => 'card_demo',
        ]);

        $order = Order::where('customer_email', 'jordan@example.com')->first();
        $this->assertNotNull($order);
        $this->assertSame('confirmed', $order->status);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('WELCOME15', $order->promo_code);
        $this->assertSame(0, $order->delivery_fee_cents); // >= $35 free delivery
        $this->assertCount(1, $order->items);
        $this->assertSame(2, $order->items->first()->quantity);

        $response->assertRedirect(route('orders.show', $order));
        $this->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Jordan Lee');
    }

    public function test_guest_can_track_order_with_number_and_email(): void
    {
        $this->get('/orders/SAV-10415')->assertForbidden();

        $this->post(route('orders.track.lookup'), [
            'order_number' => 'SAV-10415',
            'customer_email' => 'maya.lin@example.com',
        ])->assertRedirect('/orders/SAV-10415');

        $this->get('/orders/SAV-10415')
            ->assertOk()
            ->assertSee('Maya Lin');
    }

    public function test_admin_routes_require_admin_role_and_allow_order_and_dish_management(): void
    {
        $customer = User::where('email', 'customer@savora.test')->firstOrFail();
        $admin = User::where('email', 'admin@savora.test')->firstOrFail();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kitchen Dashboard');

        $order = Order::where('order_number', 'SAV-10415')->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'delivered'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('delivered', $order->status);
        $this->assertSame('paid', $order->payment_status);

        $category = Category::firstOrFail();
        $this->actingAs($admin)
            ->post(route('admin.dishes.store'), [
                'category_id' => $category->id,
                'name' => 'Charred Broccoli Caesar',
                'subtitle' => 'Crispy capers & parmesan',
                'description' => 'Wood-roasted broccoli with lemon anchovy dressing.',
                'price' => '14.50',
                'image_url' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 12,
                'calories' => 420,
                'dietary_tags' => ['Vegetarian'],
                'is_available' => '1',
            ])
            ->assertRedirect(route('admin.dishes.index'));

        $this->assertDatabaseHas('dishes', [
            'name' => 'Charred Broccoli Caesar',
            'price_cents' => 1450,
        ]);
    }
}
