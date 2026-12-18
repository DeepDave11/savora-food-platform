<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dish;
use App\Models\DishHourlyInventory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PromoCode;
use App\Models\StoreSetting;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class FoodPlatformSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@savora.test'],
            [
                'name' => 'Chef Elena Vance',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'phone' => '+1 (555) 800-1200',
                'default_address' => '100 Culinary Plaza, Austin, TX',
            ]
        );

        $customer = User::updateOrCreate(
            ['email' => 'customer@savora.test'],
            [
                'name' => 'Alex Rivera',
                'password' => Hash::make('password'),
                'role' => 'customer',
                'phone' => '+1 (555) 234-8910',
                'default_address' => '742 Maplewood Ave, Apt 4B, Austin, TX',
            ]
        );

        $categoriesData = [
            [
                'name' => 'Signature Bowls',
                'slug' => 'signature-bowls',
                'icon' => '🥗',
                'description' => 'Warm grain and harvest bowls layered with seasonal produce.',
                'sort_order' => 1,
            ],
            [
                'name' => 'Wood-Fired Pizza',
                'slug' => 'wood-fired-pizza',
                'icon' => '🍕',
                'description' => '72-hour fermented sourdough crusts blistered in our oak oven.',
                'sort_order' => 2,
            ],
            [
                'name' => 'Artisan Burgers',
                'slug' => 'artisan-burgers',
                'icon' => '🍔',
                'description' => 'Dry-aged patties and plant-based melts on toasted brioche.',
                'sort_order' => 3,
            ],
            [
                'name' => 'Handcrafted Pasta',
                'slug' => 'handcrafted-pasta',
                'icon' => '🍝',
                'description' => 'Fresh extruded pasta tossed to order with slow-simmered sauces.',
                'sort_order' => 4,
            ],
            [
                'name' => 'Sweet Finishes',
                'slug' => 'sweet-finishes',
                'icon' => '🍰',
                'description' => 'Small-batch pastries and decadent desserts baked every morning.',
                'sort_order' => 5,
            ],
            [
                'name' => 'Craft Beverages',
                'slug' => 'craft-beverages',
                'icon' => '🥤',
                'description' => 'Cold-pressed juices, botanical spritzes, and slow-steeped teas.',
                'sort_order' => 6,
            ],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                $cat + ['is_active' => true]
            );
        }

        $dishesData = [
            [
                'category' => 'signature-bowls',
                'name' => 'Miso Glazed Salmon Bowl',
                'slug' => 'miso-glazed-salmon-bowl',
                'subtitle' => 'Forbidden black rice, pickled ginger, charred edamame & yuzu sesame',
                'description' => 'Wild-caught salmon brushed with sweet white miso and roasted until caramelized, served over warm forbidden black rice with avocado, crispy nori, pickled cucumber, and toasted sesame yuzu dressing.',
                'price_cents' => 1850,
                'compare_at_cents' => 2100,
                'image_url' => 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 18,
                'calories' => 640,
                'dietary_tags' => ['High Protein', 'Gluten-Free', 'Chef Special'],
                'is_featured' => true,
                'rating' => 4.92,
                'reviews_count' => 148,
            ],
            [
                'category' => 'signature-bowls',
                'name' => 'Mediterranean Falafel Harvest',
                'slug' => 'mediterranean-falafel-harvest',
                'subtitle' => 'Herb-crusted falafel, whipped tahini, roasted beets & sumac pita crisps',
                'description' => 'Crisp chickpea and parsley falafel over tri-color quinoa, roasted heirloom carrots, kalamata olives, cucumber-tomato salad, and lemon-garlic whipped tahini.',
                'price_cents' => 1525,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 14,
                'calories' => 540,
                'dietary_tags' => ['Vegan', 'Vegetarian'],
                'is_featured' => false,
                'rating' => 4.84,
                'reviews_count' => 93,
            ],
            [
                'category' => 'signature-bowls',
                'name' => 'Spicy Korean Gochujang Steak Bowl',
                'slug' => 'spicy-korean-gochujang-steak-bowl',
                'subtitle' => 'Seared flank steak, kimchi, jammy egg & garlic chili crunch',
                'description' => 'Charred soy-marinated flank steak sliced thin over jasmine rice with house Napa kimchi, blistered green beans, soft-boiled egg, and sweet-heat gochujang glaze.',
                'price_cents' => 1975,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1540189549336-e6e99c3679fe?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 20,
                'calories' => 720,
                'dietary_tags' => ['Spicy', 'High Protein'],
                'is_featured' => false,
                'rating' => 4.89,
                'reviews_count' => 112,
            ],
            [
                'category' => 'wood-fired-pizza',
                'name' => 'Hot Honey Soppressata Pie',
                'slug' => 'hot-honey-soppressata-pie',
                'subtitle' => 'San Marzano tomatoes, fior di latte, Calabrian chili & wildflower honey',
                'description' => 'Blistered 72-hour sourdough crust topped with crushed San Marzano tomatoes, creamy fior di latte, crispy dry-cured soppressata cups, basil leaves, and Calabrian chili-infused honey.',
                'price_cents' => 2100,
                'compare_at_cents' => 2400,
                'image_url' => 'https://images.unsplash.com/photo-1565299624946-b28f40a0ae38?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 22,
                'calories' => 890,
                'dietary_tags' => ['Spicy', 'Chef Special'],
                'is_featured' => true,
                'rating' => 4.95,
                'reviews_count' => 210,
            ],
            [
                'category' => 'wood-fired-pizza',
                'name' => 'Truffle Wild Mushroom Margherita',
                'slug' => 'truffle-wild-mushroom-margherita',
                'subtitle' => 'Roasted cremini & oyster mushrooms, thyme ricotta & aged parmigiano',
                'description' => 'Charred sourdough base layered with whipped lemon thyme ricotta, roasted cremini and king oyster mushrooms, smoked mozzarella, and a drizzle of black truffle olive oil.',
                'price_cents' => 1950,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 20,
                'calories' => 780,
                'dietary_tags' => ['Vegetarian'],
                'is_featured' => false,
                'rating' => 4.86,
                'reviews_count' => 87,
            ],
            [
                'category' => 'artisan-burgers',
                'name' => 'Savora Double Smash Burger',
                'slug' => 'savora-double-smash-burger',
                'subtitle' => 'Aged white cheddar, caramelized shallot jam & house burger sauce',
                'description' => 'Two lacy-edged dry-aged beef patties seared on cast iron with melted Vermont white cheddar, sweet shallot bacon jam, dill pickles, and tangy Savora sauce on toasted potato brioche.',
                'price_cents' => 1695,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 16,
                'calories' => 840,
                'dietary_tags' => ['High Protein', 'Chef Special'],
                'is_featured' => true,
                'rating' => 4.91,
                'reviews_count' => 176,
            ],
            [
                'category' => 'artisan-burgers',
                'name' => 'Crispy Nashville Hot Chicken Brioche',
                'slug' => 'crispy-nashville-hot-chicken-brioche',
                'subtitle' => 'Buttermilk fried thigh, cayenne honey glaze & bread-and-butter slaw',
                'description' => 'Free-range chicken thigh brined 24 hours in spiced buttermilk, fried crisp, brushed with smoky cayenne-brown sugar oil, and topped with cooling apple cider slaw.',
                'price_cents' => 1625,
                'compare_at_cents' => 1800,
                'image_url' => 'https://images.unsplash.com/photo-1606755962773-d324e0a13086?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 18,
                'calories' => 790,
                'dietary_tags' => ['Spicy', 'High Protein'],
                'is_featured' => false,
                'rating' => 4.82,
                'reviews_count' => 134,
            ],
            [
                'category' => 'handcrafted-pasta',
                'name' => 'Spicy Vodka Rigatoni Alla Crema',
                'slug' => 'spicy-vodka-rigatoni-alla-crema',
                'subtitle' => 'Bronze-die rigatoni, Calabrian tomato cream & whipped burrata',
                'description' => 'Al dente bronze-die rigatoni glossed in a slow-simmered tomato-shallot vodka cream sauce with Calabrian chili paste, crowned with cold stracciatella burrata and fresh basil.',
                'price_cents' => 1895,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1621996346565-e3dbc646d9a9?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 19,
                'calories' => 760,
                'dietary_tags' => ['Vegetarian', 'Spicy', 'Chef Special'],
                'is_featured' => true,
                'rating' => 4.94,
                'reviews_count' => 164,
            ],
            [
                'category' => 'handcrafted-pasta',
                'name' => 'Roasted Garlic & Lemon Herb Linguine',
                'slug' => 'roasted-garlic-lemon-herb-linguine',
                'subtitle' => 'Confit garlic, Meyer lemon zest, toasted pine nuts & baby spinach',
                'description' => 'Silky plant-forward linguine tossed with golden confit garlic oil, Meyer lemon juice, wilted baby spinach, sweet cherry tomatoes, and crunchy herb-toasted pangrattato.',
                'price_cents' => 1650,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1563379926898-05f4575a45d8?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 15,
                'calories' => 610,
                'dietary_tags' => ['Vegan', 'Vegetarian'],
                'is_featured' => false,
                'rating' => 4.78,
                'reviews_count' => 68,
            ],
            [
                'category' => 'sweet-finishes',
                'name' => 'Burnt Basque Vanilla Bean Cheesecake',
                'slug' => 'burnt-basque-vanilla-bean-cheesecake',
                'subtitle' => 'Caramelized crust, custard center & blackberry thyme compote',
                'description' => 'Baked at high heat for a deeply caramelized, smoky top and a molten Madagascar vanilla bean center, served with tart blackberry thyme compote.',
                'price_cents' => 950,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1533134242443-d4fd215305ad?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 8,
                'calories' => 460,
                'dietary_tags' => ['Vegetarian', 'Gluten-Free'],
                'is_featured' => false,
                'rating' => 4.93,
                'reviews_count' => 121,
            ],
            [
                'category' => 'sweet-finishes',
                'name' => 'Espresso Mascarpone Tiramisu Jar',
                'slug' => 'espresso-mascarpone-tiramisu-jar',
                'subtitle' => 'Savoiardi biscuits, dark roast espresso & Valrhona cocoa dust',
                'description' => 'Layered house-baked ladyfingers soaked in single-origin espresso with whipped mascarpone zabaglione and bitter Valrhona cocoa powder.',
                'price_cents' => 875,
                'compare_at_cents' => 1000,
                'image_url' => 'https://images.unsplash.com/photo-1571877227200-a0d98ea607e9?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 5,
                'calories' => 410,
                'dietary_tags' => ['Vegetarian'],
                'is_featured' => false,
                'rating' => 4.88,
                'reviews_count' => 95,
            ],
            [
                'category' => 'craft-beverages',
                'name' => 'Blood Orange Rosemary Spritz',
                'slug' => 'blood-orange-rosemary-spritz',
                'subtitle' => 'Fresh-pressed Sicilian blood orange, sparkling mineral water & herbs',
                'description' => 'Bright, lightly sparkling zero-proof refresher crafted with cold-pressed blood orange juice, rosemary simple syrup, and crisp mineral fizz.',
                'price_cents' => 550,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 4,
                'calories' => 95,
                'dietary_tags' => ['Vegan', 'Gluten-Free'],
                'is_featured' => false,
                'rating' => 4.85,
                'reviews_count' => 54,
            ],
            [
                'category' => 'craft-beverages',
                'name' => 'Iced Ceremonial Matcha Oat Latte',
                'slug' => 'iced-ceremonial-matcha-oat-latte',
                'subtitle' => 'First-harvest Uji matcha whisked over creamy oat milk & agave',
                'description' => 'Stone-ground ceremonial Uji matcha whisked to order and poured over silky barista oat milk with a touch of raw blue agave.',
                'price_cents' => 625,
                'compare_at_cents' => null,
                'image_url' => 'https://images.unsplash.com/photo-1515823064-d6e0c04616a7?auto=format&fit=crop&w=900&q=80',
                'prep_time_minutes' => 5,
                'calories' => 140,
                'dietary_tags' => ['Vegan', 'Gluten-Free'],
                'is_featured' => false,
                'rating' => 4.90,
                'reviews_count' => 79,
            ],
        ];

        $dishes = [];
        foreach ($dishesData as $item) {
            $category = $categories[$item['category']];
            unset($item['category']);

            $dishes[$item['slug']] = Dish::updateOrCreate(
                ['slug' => $item['slug']],
                $item + [
                    'category_id' => $category->id,
                    'is_available' => true,
                ]
            );
        }

        $promos = [
            [
                'code' => 'WELCOME15',
                'description' => '15% off orders over $15',
                'discount_type' => 'percent',
                'discount_value' => 15,
                'min_order_cents' => 1500,
                'is_active' => true,
            ],
            [
                'code' => 'SAVE5',
                'description' => '$5 off orders over $25',
                'discount_type' => 'fixed',
                'discount_value' => 500,
                'min_order_cents' => 2500,
                'is_active' => true,
            ],
            [
                'code' => 'FEAST20',
                'description' => '20% off feast orders over $50',
                'discount_type' => 'percent',
                'discount_value' => 20,
                'min_order_cents' => 5000,
                'is_active' => true,
            ],
        ];

        foreach ($promos as $promo) {
            PromoCode::updateOrCreate(['code' => $promo['code']], $promo);
        }

        // Seed Store Settings (defaults only if not already customized)
        foreach (StoreSetting::DEFAULTS as $key => $meta) {
            StoreSetting::firstOrCreate(
                ['key' => $key],
                [
                    'value' => $meta['value'],
                    'group' => $meta['group'],
                    'type' => $meta['type'],
                ]
            );
        }
        StoreSetting::flushCache();

        // Seed 3 full days of hour-wise inventory using meal-period demand curves
        $inventoryService = app(InventoryService::class);
        $dishModels = Dish::with('category')->get();
        $today = now()->startOfDay();
        for ($offset = 0; $offset < 3; $offset++) {
            $inventoryService->generateDayInventory(
                $today->copy()->addDays($offset)->toDateString(),
                false,
                $dishModels
            );
        }

        if (Order::count() === 0) {
            $this->seedSampleOrders($customer, $dishes, $inventoryService);
            $this->applyDemoStockHighlights($dishes, $inventoryService);
        }
    }

    private function applyDemoStockHighlights(array $dishes, InventoryService $inventoryService): void
    {
        $slot = $inventoryService->getDefaultSlot();

        // Make one dish low-stock (2 left) and one dish sold out in the current slot
        // so live stock badges are immediately visible on the storefront.
        if (isset($dishes['burnt-basque-vanilla-bean-cheesecake'])) {
            $inv = DishHourlyInventory::where('dish_id', $dishes['burnt-basque-vanilla-bean-cheesecake']->id)
                ->whereDate('inventory_date', $slot['date'])
                ->where('hour', $slot['hour'])
                ->first();
            if ($inv) {
                $targetSold = max(0, $inv->initial_quantity - 2);
                $inv->update([
                    'initial_quantity' => max($inv->sold_quantity + 2, $inv->initial_quantity),
                    'sold_quantity' => max($inv->sold_quantity, $targetSold),
                    'low_stock_threshold' => 3,
                ]);
            }
        }

        if (isset($dishes['espresso-mascarpone-tiramisu-jar'])) {
            $inv = DishHourlyInventory::where('dish_id', $dishes['espresso-mascarpone-tiramisu-jar']->id)
                ->whereDate('inventory_date', $slot['date'])
                ->where('hour', $slot['hour'])
                ->first();
            if ($inv) {
                $inv->update([
                    'sold_quantity' => $inv->initial_quantity,
                ]);
            }
        }

        // Also highlight one popular dinner dish as low stock (1 left) in the default slot
        if (isset($dishes['spicy-korean-gochujang-steak-bowl'])) {
            $inv = DishHourlyInventory::where('dish_id', $dishes['spicy-korean-gochujang-steak-bowl']->id)
                ->whereDate('inventory_date', $slot['date'])
                ->where('hour', $slot['hour'])
                ->first();
            if ($inv) {
                $inv->update([
                    'initial_quantity' => max($inv->sold_quantity + 1, $inv->initial_quantity),
                    'sold_quantity' => max($inv->sold_quantity, max(0, $inv->initial_quantity - 1)),
                    'low_stock_threshold' => 3,
                ]);
            }
        }
    }

    private function seedSampleOrders(User $customer, array $dishes, InventoryService $inventoryService): void
    {
        $today = now()->toDateString();
        $defaultSlot = $inventoryService->getDefaultSlot();
        $defaultHour = $defaultSlot['hour'];
        $defaultDate = $defaultSlot['date'];
        $open = $inventoryService->getOpenHour();
        $close = $inventoryService->getCloseHour();
        $clampHour = fn (int $h): int => max($open, min($close, $h));

        $orders = [
            [
                'order_number' => 'SAV-10412',
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'delivery_address' => $customer->default_address,
                'delivery_notes' => 'Gate code #4421, leave on porch bench.',
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $defaultDate,
                'scheduled_hour' => $defaultHour,
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'out_for_delivery',
                'promo_code' => 'WELCOME15',
                'items' => [
                    ['slug' => 'miso-glazed-salmon-bowl', 'qty' => 1, 'notes' => 'Extra pickled ginger'],
                    ['slug' => 'blood-orange-rosemary-spritz', 'qty' => 2, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10408',
                'user_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
                'delivery_address' => $customer->default_address,
                'delivery_notes' => null,
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(13),
                'payment_method' => 'cod',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => null,
                'items' => [
                    ['slug' => 'hot-honey-soppressata-pie', 'qty' => 1, 'notes' => 'Well done crust'],
                    ['slug' => 'burnt-basque-vanilla-bean-cheesecake', 'qty' => 1, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10415',
                'user_id' => null,
                'customer_name' => 'Maya Lin',
                'customer_email' => 'maya.lin@example.com',
                'customer_phone' => '+1 (555) 902-3411',
                'delivery_address' => null,
                'delivery_notes' => 'Will pick up at the front counter.',
                'fulfillment_type' => 'pickup',
                'scheduled_date' => $defaultDate,
                'scheduled_hour' => $defaultHour,
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'preparing',
                'promo_code' => 'SAVE5',
                'items' => [
                    ['slug' => 'savora-double-smash-burger', 'qty' => 2, 'notes' => 'No pickles on one'],
                    ['slug' => 'iced-ceremonial-matcha-oat-latte', 'qty' => 1, 'notes' => 'Light ice'],
                ],
            ],
            [
                'order_number' => 'SAV-10401',
                'user_id' => null,
                'customer_name' => 'Priya Sharma',
                'customer_email' => 'priya.sharma@example.com',
                'customer_phone' => '+91 98200 11223',
                'delivery_address' => '14 Indiranagar 100ft Rd, Bengaluru',
                'delivery_notes' => 'Ring intercom 204',
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(11),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => 'WELCOME15',
                'items' => [
                    ['slug' => 'mediterranean-falafel-harvest', 'qty' => 2, 'notes' => null],
                    ['slug' => 'iced-ceremonial-matcha-oat-latte', 'qty' => 2, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10402',
                'user_id' => null,
                'customer_name' => 'Rohan Mehta',
                'customer_email' => 'rohan.mehta@example.com',
                'customer_phone' => '+91 98111 44556',
                'delivery_address' => '88 Linking Rd, Bandra West',
                'delivery_notes' => null,
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(12),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => null,
                'items' => [
                    ['slug' => 'miso-glazed-salmon-bowl', 'qty' => 2, 'notes' => null],
                    ['slug' => 'spicy-korean-gochujang-steak-bowl', 'qty' => 1, 'notes' => 'Extra kimchi'],
                ],
            ],
            [
                'order_number' => 'SAV-10403',
                'user_id' => null,
                'customer_name' => 'Liam O’Connor',
                'customer_email' => 'liam.oconnor@example.com',
                'customer_phone' => '+1 (555) 310-7741',
                'delivery_address' => '210 Congress Ave, Suite 5',
                'delivery_notes' => 'Leave at reception desk',
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(12),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => 'SAVE5',
                'items' => [
                    ['slug' => 'savora-double-smash-burger', 'qty' => 2, 'notes' => null],
                    ['slug' => 'blood-orange-rosemary-spritz', 'qty' => 2, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10404',
                'user_id' => null,
                'customer_name' => 'Ananya Patel',
                'customer_email' => 'ananya.patel@example.com',
                'customer_phone' => '+91 99000 33445',
                'delivery_address' => null,
                'delivery_notes' => 'Picking up post-meeting',
                'fulfillment_type' => 'pickup',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(14),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => null,
                'items' => [
                    ['slug' => 'spicy-vodka-rigatoni-alla-crema', 'qty' => 2, 'notes' => 'Extra burrata'],
                    ['slug' => 'espresso-mascarpone-tiramisu-jar', 'qty' => 2, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10405',
                'user_id' => null,
                'customer_name' => 'Chloe Bennett',
                'customer_email' => 'chloe.b@example.com',
                'customer_phone' => '+1 (555) 745-8900',
                'delivery_address' => '15B Parkview Terrace',
                'delivery_notes' => null,
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(16),
                'payment_method' => 'cod',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => null,
                'items' => [
                    ['slug' => 'burnt-basque-vanilla-bean-cheesecake', 'qty' => 2, 'notes' => null],
                    ['slug' => 'iced-ceremonial-matcha-oat-latte', 'qty' => 2, 'notes' => 'Less sweet'],
                ],
            ],
            [
                'order_number' => 'SAV-10406',
                'user_id' => null,
                'customer_name' => 'Kabir Joshi',
                'customer_email' => 'kabir.j@example.com',
                'customer_phone' => '+91 98765 22334',
                'delivery_address' => '9 Koregaon Park Ln 7',
                'delivery_notes' => null,
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(18),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => 'FEAST20',
                'items' => [
                    ['slug' => 'hot-honey-soppressata-pie', 'qty' => 2, 'notes' => null],
                    ['slug' => 'truffle-wild-mushroom-margherita', 'qty' => 1, 'notes' => null],
                    ['slug' => 'blood-orange-rosemary-spritz', 'qty' => 3, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10407',
                'user_id' => null,
                'customer_name' => 'Sofia Morales',
                'customer_email' => 'sofia.m@example.com',
                'customer_phone' => '+1 (555) 602-1199',
                'delivery_address' => '412 South Lamar Blvd',
                'delivery_notes' => 'Leave at side door',
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(19),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'delivered',
                'promo_code' => 'SAVE5',
                'items' => [
                    ['slug' => 'crispy-nashville-hot-chicken-brioche', 'qty' => 2, 'notes' => 'Medium spice'],
                    ['slug' => 'roasted-garlic-lemon-herb-linguine', 'qty' => 1, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10409',
                'user_id' => null,
                'customer_name' => 'Arjun Nair',
                'customer_email' => 'arjun.nair@example.com',
                'customer_phone' => '+91 98450 66778',
                'delivery_address' => '23 MG Road Residency',
                'delivery_notes' => null,
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(19),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'preparing',
                'promo_code' => null,
                'items' => [
                    ['slug' => 'spicy-vodka-rigatoni-alla-crema', 'qty' => 2, 'notes' => null],
                    ['slug' => 'hot-honey-soppressata-pie', 'qty' => 1, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10410',
                'user_id' => null,
                'customer_name' => 'Hannah Kim',
                'customer_email' => 'hannah.kim@example.com',
                'customer_phone' => '+1 (555) 881-2040',
                'delivery_address' => null,
                'delivery_notes' => 'Curbside pickup',
                'fulfillment_type' => 'pickup',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(20),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'confirmed',
                'promo_code' => 'WELCOME15',
                'items' => [
                    ['slug' => 'spicy-korean-gochujang-steak-bowl', 'qty' => 2, 'notes' => 'Soft egg on side'],
                    ['slug' => 'espresso-mascarpone-tiramisu-jar', 'qty' => 1, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10411',
                'user_id' => null,
                'customer_name' => 'Dev Kapoor',
                'customer_email' => 'dev.kapoor@example.com',
                'customer_phone' => '+91 98100 55443',
                'delivery_address' => '55 Civil Lines Enclave',
                'delivery_notes' => null,
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $today,
                'scheduled_hour' => $clampHour(20),
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'confirmed',
                'promo_code' => null,
                'items' => [
                    ['slug' => 'truffle-wild-mushroom-margherita', 'qty' => 2, 'notes' => null],
                    ['slug' => 'burnt-basque-vanilla-bean-cheesecake', 'qty' => 2, 'notes' => null],
                ],
            ],
            [
                'order_number' => 'SAV-10413',
                'user_id' => null,
                'customer_name' => 'Ethan Brooks',
                'customer_email' => 'ethan.b@example.com',
                'customer_phone' => '+1 (555) 449-8821',
                'delivery_address' => '901 East Cesar Chavez St',
                'delivery_notes' => null,
                'fulfillment_type' => 'delivery',
                'scheduled_date' => $defaultDate,
                'scheduled_hour' => $defaultHour,
                'payment_method' => 'card_demo',
                'payment_status' => 'paid',
                'status' => 'pending',
                'promo_code' => null,
                'items' => [
                    ['slug' => 'hot-honey-soppressata-pie', 'qty' => 2, 'notes' => 'Extra chili honey'],
                    ['slug' => 'crispy-nashville-hot-chicken-brioche', 'qty' => 1, 'notes' => null],
                ],
            ],
        ];

        $deliveryFeeSetting = StoreSetting::getInt('delivery_fee_cents', 399);
        $freeThreshold = StoreSetting::getInt('free_delivery_threshold_cents', 3500);
        $taxRate = StoreSetting::getInt('tax_rate_percent', 8) / 100;

        foreach ($orders as $data) {
            $subtotal = 0;
            $lineItems = [];
            foreach ($data['items'] as $item) {
                $dish = $dishes[$item['slug']];
                $lineTotal = $dish->price_cents * $item['qty'];
                $subtotal += $lineTotal;
                $lineItems[] = [
                    'dish_id' => $dish->id,
                    'dish_name' => $dish->name,
                    'unit_price_cents' => $dish->price_cents,
                    'quantity' => $item['qty'],
                    'line_total_cents' => $lineTotal,
                    'special_instructions' => $item['notes'],
                ];
            }

            $discount = 0;
            if ($data['promo_code']) {
                $promo = PromoCode::where('code', $data['promo_code'])->first();
                $discount = $promo ? $promo->calculateDiscountCents($subtotal) : 0;
            }

            $deliveryFee = ($data['fulfillment_type'] === 'delivery' && $subtotal < $freeThreshold) ? $deliveryFeeSetting : 0;
            $taxable = max(0, $subtotal - $discount);
            $tax = (int) round($taxable * $taxRate);
            $total = $taxable + $deliveryFee + $tax;

            $order = Order::create([
                'order_number' => $data['order_number'],
                'user_id' => $data['user_id'],
                'customer_name' => $data['customer_name'],
                'customer_email' => $data['customer_email'],
                'customer_phone' => $data['customer_phone'],
                'delivery_address' => $data['delivery_address'],
                'delivery_notes' => $data['delivery_notes'],
                'fulfillment_type' => $data['fulfillment_type'],
                'scheduled_date' => $data['scheduled_date'],
                'scheduled_hour' => $data['scheduled_hour'],
                'stock_deducted' => false,
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_status'],
                'status' => $data['status'],
                'subtotal_cents' => $subtotal,
                'delivery_fee_cents' => $deliveryFee,
                'tax_cents' => $tax,
                'discount_cents' => $discount,
                'promo_code' => $data['promo_code'],
                'total_cents' => $total,
            ]);

            foreach ($lineItems as $line) {
                $order->items()->create($line);
            }

            // Deduct from matching hour slot so inventory & orders stay consistent
            $inventoryService->reserveStockForOrder($order, $lineItems);
        }
    }
}
