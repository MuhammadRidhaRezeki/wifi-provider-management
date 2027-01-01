<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Slice 10 — admin CSV exports: customers and payments download as
 * CSV matching the list filters, with the ID card number left out
 * and spreadsheet formula injection guarded.
 */
class CsvExportTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    public function test_admin_can_export_customers_as_csv(): void
    {
        Customer::factory()->create(['name' => 'Andi Pratama', 'phone' => '081200000001']);
        Customer::factory()->create(['name' => 'Siti Rahma', 'phone' => '081200000002']);

        $response = $this->actingAs($this->admin())->get(route('customers.export'));

        $response->assertOk();
        $response->assertDownload('customers-'.now()->toDateString().'.csv');

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('ID,Name,Phone,Email,Address,Status,Package', $csv);
        $this->assertStringContainsString('Andi Pratama', $csv);
        $this->assertStringContainsString('Siti Rahma', $csv);
    }

    public function test_customer_export_respects_search_and_status_filters(): void
    {
        Customer::factory()->create(['name' => 'Andi Pratama', 'status' => 'active']);
        Customer::factory()->create(['name' => 'Andi Wijaya', 'status' => 'suspended']);
        Customer::factory()->create(['name' => 'Siti Rahma', 'status' => 'active']);

        $csv = $this->actingAs($this->admin())
            ->get(route('customers.export', ['search' => 'Andi', 'status' => 'active']))
            ->streamedContent();

        $this->assertStringContainsString('Andi Pratama', $csv);
        $this->assertStringNotContainsString('Andi Wijaya', $csv);
        $this->assertStringNotContainsString('Siti Rahma', $csv);
    }

    public function test_customer_export_includes_active_package_but_never_id_card_number(): void
    {
        $customer = Customer::factory()->create(['id_card_number' => '1107000000000001']);
        $subscription = Subscription::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'active',
        ]);

        $csv = $this->actingAs($this->admin())
            ->get(route('customers.export'))
            ->streamedContent();

        $this->assertStringContainsString($subscription->package->name, $csv);
        $this->assertStringNotContainsString('1107000000000001', $csv);
        $this->assertStringNotContainsString('ID card', $csv);
    }

    public function test_customer_export_guards_against_formula_injection(): void
    {
        Customer::factory()->create(['name' => '=HYPERLINK("https://evil.example","click")']);
        Customer::factory()->create(['name' => '@SUM(1+1)']);

        $csv = $this->actingAs($this->admin())
            ->get(route('customers.export'))
            ->streamedContent();

        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString("'@SUM(1+1)", $csv);
        $this->assertStringNotContainsString(',=HYPERLINK', $csv);
    }

    public function test_only_admins_can_export_customers(): void
    {
        // Guest first: actingAs persists across requests in one test.
        $this->get(route('customers.export'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('customers.export'))
            ->assertForbidden();

        $this->actingAs(User::factory()->customer()->create())
            ->get(route('customers.export'))
            ->assertForbidden();
    }

    public function test_admin_can_export_payments_as_csv(): void
    {
        $payment = Payment::factory()->create([
            'amount' => 250000,
            'status' => 'paid',
            'reference' => 'INV-00042',
            'paid_at' => now(),
        ]);

        $response = $this->actingAs($this->admin())->get(route('payments.export'));

        $response->assertOk();
        $response->assertDownload('payments-'.now()->toDateString().'.csv');

        $csv = $response->streamedContent();
        // fputcsv quotes headers containing spaces.
        $this->assertStringContainsString('ID,Reference,Customer,Phone,Package,"Amount (IDR)"', $csv);
        $this->assertStringContainsString('INV-00042', $csv);
        $this->assertStringContainsString($payment->customer->name, $csv);
        $this->assertStringContainsString('250000', $csv);
    }

    public function test_payment_export_respects_status_and_method_filters(): void
    {
        Payment::factory()->create(['reference' => 'INV-PAID-CASH', 'status' => 'paid', 'payment_method' => 'cash']);
        Payment::factory()->create(['reference' => 'INV-PAID-QRIS', 'status' => 'paid', 'payment_method' => 'qris']);
        Payment::factory()->create(['reference' => 'INV-PENDING', 'status' => 'pending', 'payment_method' => 'cash']);

        $csv = $this->actingAs($this->admin())
            ->get(route('payments.export', ['status' => 'paid', 'method' => 'qris']))
            ->streamedContent();

        $this->assertStringContainsString('INV-PAID-QRIS', $csv);
        $this->assertStringNotContainsString('INV-PAID-CASH', $csv);
        $this->assertStringNotContainsString('INV-PENDING', $csv);
    }

    public function test_only_admins_can_export_payments(): void
    {
        // Customers may list their own bills, but the export is an
        // admin bookkeeping file covering every customer.
        $this->actingAs(User::factory()->customer()->create())
            ->get(route('payments.export'))
            ->assertForbidden();

        $this->actingAs(User::factory()->technician()->create())
            ->get(route('payments.export'))
            ->assertForbidden();
    }

    public function test_export_buttons_appear_on_the_admin_lists(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('customers.index'))
            ->assertOk()
            ->assertSee('Export CSV');

        $this->actingAs($admin)->get(route('payments.index'))
            ->assertOk()
            ->assertSee('Export CSV');
    }
}
