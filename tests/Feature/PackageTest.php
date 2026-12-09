<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PackageTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Home 30 Mbps',
            'speed_mbps' => 30,
            'price_monthly' => 250000,
            'description' => 'For streaming and video calls.',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_can_create_a_package(): void
    {
        $response = $this->actingAs($this->admin())->post('/packages', $this->validData());

        $package = Package::where('name', 'Home 30 Mbps')->firstOrFail();
        $response->assertRedirect(route('packages.show', $package));
        $this->assertDatabaseHas('packages', [
            'name' => 'Home 30 Mbps',
            'speed_mbps' => 30,
            'price_monthly' => 250000,
            'is_active' => true,
        ]);
        $this->assertSame('Rp 250.000', $package->formatted_price);
    }

    public function test_package_creation_rejects_a_speed_below_one_mbps(): void
    {
        $this->actingAs($this->admin())
            ->post('/packages', $this->validData(['speed_mbps' => 0]))
            ->assertSessionHasErrors('speed_mbps');
    }

    public function test_package_creation_rejects_a_negative_price(): void
    {
        $this->actingAs($this->admin())
            ->post('/packages', $this->validData(['price_monthly' => -1]))
            ->assertSessionHasErrors('price_monthly');
    }

    public function test_admin_can_update_a_package_price(): void
    {
        $package = Package::factory()->create(['price_monthly' => 200000]);

        $response = $this->actingAs($this->admin())->put(
            route('packages.update', $package),
            $this->validData(['name' => $package->name, 'price_monthly' => 275000])
        );

        $response->assertRedirect(route('packages.show', $package));
        $this->assertDatabaseHas('packages', ['id' => $package->id, 'price_monthly' => 275000]);
    }

    public function test_package_cannot_be_deleted_while_subscriptions_use_it(): void
    {
        $package = Package::factory()->create();
        Subscription::factory()->create(['package_id' => $package->id]);

        $response = $this->actingAs($this->admin())->delete(route('packages.destroy', $package));

        $response->assertRedirect(route('packages.show', $package));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('packages', ['id' => $package->id]);
    }

    public function test_package_can_be_deleted_when_nothing_uses_it(): void
    {
        $package = Package::factory()->create();

        $response = $this->actingAs($this->admin())->delete(route('packages.destroy', $package));

        $response->assertRedirect(route('packages.index'));
        $this->assertDatabaseMissing('packages', ['id' => $package->id]);
    }

    public function test_customer_cannot_list_packages(): void
    {
        $this->actingAs(User::factory()->customer()->create())
            ->get('/packages')
            ->assertForbidden();
    }
}
