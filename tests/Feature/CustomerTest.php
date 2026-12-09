<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Budi Hartono',
            'phone' => '081234567800',
            'email' => 'budi@example.com',
            'address' => 'Jl. Merdeka No. 1, Lhokseumawe',
            'id_card_number' => '1101010101010001',
            'status' => 'active',
            'notes' => null,
        ], $overrides);
    }

    public function test_admin_can_list_customers_but_other_roles_cannot(): void
    {
        $this->get('/customers')->assertRedirect(route('login'));
        $this->actingAs($this->admin())->get('/customers')->assertOk();
        $this->actingAs(User::factory()->technician()->create())->get('/customers')->assertForbidden();
        $this->actingAs(User::factory()->customer()->create())->get('/customers')->assertForbidden();
    }

    public function test_admin_can_create_a_customer(): void
    {
        $response = $this->actingAs($this->admin())->post('/customers', $this->validData());

        $customer = Customer::where('email', 'budi@example.com')->firstOrFail();
        $response->assertRedirect(route('customers.show', $customer));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('customers', [
            'name' => 'Budi Hartono',
            'phone' => '081234567800',
            'status' => 'active',
        ]);
    }

    public function test_customer_creation_requires_name_phone_address_and_status(): void
    {
        $response = $this->actingAs($this->admin())->post('/customers', [
            'email' => 'nope@example.com',
        ]);

        $response->assertSessionHasErrors(['name', 'phone', 'address', 'status']);
        $this->assertDatabaseMissing('customers', ['email' => 'nope@example.com']);
    }

    public function test_customer_creation_rejects_an_invalid_status(): void
    {
        $this->actingAs($this->admin())
            ->post('/customers', $this->validData(['status' => 'ghost']))
            ->assertSessionHasErrors('status');
    }

    public function test_admin_can_update_a_customer(): void
    {
        $customer = Customer::factory()->create(['name' => 'Old Name']);

        $response = $this->actingAs($this->admin())->put(
            route('customers.update', $customer),
            $this->validData(['name' => 'New Name', 'email' => $customer->email])
        );

        $response->assertRedirect(route('customers.show', $customer));
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'New Name']);
    }

    public function test_customer_cannot_be_deleted_while_they_have_an_active_subscription(): void
    {
        $customer = Customer::factory()->create();
        Subscription::factory()->create(['customer_id' => $customer->id, 'status' => 'active']);

        $response = $this->actingAs($this->admin())->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.show', $customer));
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_customer_can_be_deleted_when_they_have_no_active_subscription(): void
    {
        $customer = Customer::factory()->create();

        $response = $this->actingAs($this->admin())->delete(route('customers.destroy', $customer));

        $response->assertRedirect(route('customers.index'));
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_customer_can_view_their_own_profile_page(): void
    {
        $user = User::factory()->customer()->create(['name' => 'Siti Rahma']);
        Customer::factory()->create(['user_id' => $user->id, 'name' => 'Siti Rahma']);

        $response = $this->actingAs($user)->get('/my-profile');

        $response->assertOk();
        $response->assertSee('Siti Rahma');
    }

    public function test_customer_profile_page_loads_even_without_a_linked_profile(): void
    {
        $user = User::factory()->customer()->create();

        $this->actingAs($user)->get('/my-profile')->assertOk();
    }

    public function test_technician_cannot_open_the_customer_profile_page(): void
    {
        $this->actingAs(User::factory()->technician()->create())
            ->get('/my-profile')
            ->assertForbidden();
    }
}
