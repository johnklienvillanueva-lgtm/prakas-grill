<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Menu;
use Illuminate\Support\Facades\File;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;

class CheckoutAndBladeTest extends TestCase
{
    use RefreshDatabase;

    /* 🧩 1. Full checkout happy path */
    #[Test]
    public function it_allows_an_authenticated_user_to_checkout(): void
    {
        $user = User::factory()->create();
        $menu = Menu::factory()->create([
            'name' => 'Grilled Chicken',
            'price' => 50,
            'stock' => 10,
        ]);

        $payload = [
            'subtotal' => 100,
            'vat' => 12,
            'discount' => 10,
            'total_amount' => 102,
            'cash_tendered' => 200,
            'payment_type' => 'cash',
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'quantity' => 2,
                    'price' => 50,
                    'subtotal' => 100,
                ],
            ],
        ];

        $response = $this->actingAs($user)->postJson('/checkout', $payload);
        $response->assertStatus(201);

        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'total_amount' => 102,
        ]);

        $this->assertEquals(8, $menu->fresh()->stock); // 10 - 2
    }

    /* 🧩 2. Rollback on insufficient stock */
    #[Test]
    public function it_rolls_back_if_stock_is_insufficient(): void
    {
        $user = User::factory()->create();
        $menu = Menu::factory()->create([
            'name' => 'Grilled Chicken',
            'price' => 50,
            'stock' => 1, // Only 1 available
        ]);

        $payload = [
            'subtotal' => 100,
            'vat' => 12,
            'discount' => 0,
            'total_amount' => 112,
            'cash_tendered' => 200,
            'payment_type' => 'cash',
            'items' => [
                [
                    'menu_id' => $menu->id,
                    'quantity' => 5, // More than stock
                    'price' => 20,
                    'subtotal' => 100,
                ],
            ],
        ];

        $response = $this->actingAs($user)->postJson('/checkout', $payload);

        $response->assertStatus(422)
                 ->assertJson(['error' => "Not enough stock for {$menu->name}"]);

        // ✅ Ensure rollback happened
        $this->assertDatabaseMissing('transactions', ['user_id' => $user->id]);
        $this->assertEquals(1, $menu->fresh()->stock);
    }

    /* 🧩 3. Reject unauthenticated user */
    #[Test]
    public function it_rejects_checkout_when_not_authenticated(): void
    {
        $response = $this->postJson('/checkout', []);
        $response->assertStatus(401);
    }

    /* 🧩 4. Validation error for invalid payload */
    #[Test]
    public function it_returns_validation_errors_for_invalid_payload(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson('/checkout', []);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'subtotal',
            'vat',
            'total_amount',
            'cash_tendered',
            'payment_type',
        ]);
    }

    /* 🧩 5. Blade compilation test (checks all .blade.php files) */
    #[Test]
    public function all_blade_views_compile_without_error(): void
    {
        $views = File::allFiles(resource_path('views'));

        foreach ($views as $view) {
            if ($view->getExtension() !== 'php') {
                continue;
            }

            $content = File::get($view->getPathname());

            try {
                app('blade.compiler')->compileString($content);
                $this->assertTrue(true, "✅ {$view->getFilename()} compiled successfully");
            } catch (\Throwable $e) {
                $this->fail("❌ Error compiling {$view->getFilename()}: {$e->getMessage()}");
            }
        }
    }
}
