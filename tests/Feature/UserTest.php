<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Dedi Teknisi',
            'email' => 'dedi@example.com',
            'phone' => '081234567800',
            'role' => 'technician',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_admin_can_list_users_but_other_roles_cannot(): void
    {
        $this->get('/users')->assertRedirect(route('login'));
        $this->actingAs($this->admin())->get('/users')->assertOk();
        $this->actingAs(User::factory()->technician()->create())->get('/users')->assertForbidden();
        $this->actingAs(User::factory()->customer()->create())->get('/users')->assertForbidden();
    }

    public function test_admin_can_create_a_technician(): void
    {
        $response = $this->actingAs($this->admin())->post('/users', $this->validData());

        $user = User::where('email', 'dedi@example.com')->firstOrFail();
        $response->assertRedirect(route('users.show', $user));
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', [
            'email' => 'dedi@example.com',
            'role' => 'technician',
            'is_active' => true,
        ]);
        $this->assertTrue($user->is_active);
    }

    public function test_user_creation_requires_name_email_role_and_password(): void
    {
        $response = $this->actingAs($this->admin())->post('/users', [
            'email' => 'nope@example.com',
        ]);

        $response->assertSessionHasErrors(['name', 'role', 'password']);
        $this->assertDatabaseMissing('users', ['email' => 'nope@example.com']);
    }

    public function test_admin_can_change_a_users_role(): void
    {
        $technician = User::factory()->technician()->create();

        $response = $this->actingAs($this->admin())->put("/users/{$technician->id}", array_merge(
            $this->validData(),
            ['role' => 'admin', 'password' => null, 'password_confirmation' => null],
        ));

        $response->assertRedirect(route('users.show', $technician));
        $this->assertSame('admin', $technician->fresh()->role);
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->put("/users/{$admin->id}", array_merge(
            $this->validData(['email' => $admin->email]),
            ['role' => 'technician', 'password' => null, 'password_confirmation' => null],
        ));

        $response->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_an_admin_cannot_demote_themselves_while_another_admin_exists(): void
    {
        $admin = $this->admin();
        User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put("/users/{$admin->id}", array_merge(
            $this->validData(['email' => $admin->email]),
            ['role' => 'technician', 'password' => null, 'password_confirmation' => null],
        ));

        $response->assertSessionHas('error');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_deactivated_user_cannot_sign_in(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_can_deactivate_and_reactivate_a_user(): void
    {
        $technician = User::factory()->technician()->create();

        $response = $this->actingAs($this->admin())
            ->post("/users/{$technician->id}/toggle-active");

        $response->assertRedirect(route('users.show', $technician));
        $this->assertFalse($technician->fresh()->is_active);

        $this->actingAs($this->admin())->post("/users/{$technician->id}/toggle-active");
        $this->assertTrue($technician->fresh()->is_active);
    }

    public function test_an_admin_cannot_deactivate_themselves_but_may_deactivate_another_admin(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->post("/users/{$admin->id}/toggle-active");

        $response->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->is_active);

        $otherAdmin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->post("/users/{$otherAdmin->id}/toggle-active");

        $response->assertRedirect(route('users.show', $otherAdmin));
        $response->assertSessionHas('success');
        $this->assertFalse($otherAdmin->fresh()->is_active);

        // The acting admin is now the last active admin, so a second
        // admin can no longer be deactivated — re-activate first.
        $this->actingAs($admin)->post("/users/{$otherAdmin->id}/toggle-active");
        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_delete_is_refused_while_the_user_has_open_tickets_or_active_installs(): void
    {
        $admin = $this->admin();
        $technician = User::factory()->technician()->create();
        $customer = Customer::factory()->create();
        Ticket::factory()->create([
            'customer_id' => $customer->id,
            'technician_id' => $technician->id,
            'status' => 'open',
        ]);

        $response = $this->actingAs($admin)->delete("/users/{$technician->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $technician->id]);

        $technician->assignedTickets()->update(['status' => 'closed']);
        $subscription = Subscription::factory()->create([
            'customer_id' => $customer->id,
            'technician_id' => $technician->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($admin)->delete("/users/{$technician->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $technician->id]);

        $subscription->update(['status' => 'cancelled']);

        $response = $this->actingAs($admin)->delete("/users/{$technician->id}");

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $technician->id]);
    }

    public function test_delete_is_refused_for_a_user_linked_to_a_customer_profile(): void
    {
        $admin = $this->admin();
        $user = User::factory()->customer()->create();
        Customer::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($admin)->delete("/users/{$user->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    public function test_admin_cannot_delete_themselves_but_may_delete_another_admin(): void
    {
        $admin = $this->admin();

        $response = $this->actingAs($admin)->delete("/users/{$admin->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);

        // Two admins exist, so deleting the other one is allowed — one
        // admin remains afterwards.
        $otherAdmin = User::factory()->admin()->create();
        $response = $this->actingAs($admin)->delete("/users/{$otherAdmin->id}");

        $response->assertRedirect(route('users.index'));
        $this->assertDatabaseMissing('users', ['id' => $otherAdmin->id]);

        // The acting admin is now the last admin; self-delete is still refused.
        $response = $this->actingAs($admin)->delete("/users/{$admin->id}");

        $response->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
