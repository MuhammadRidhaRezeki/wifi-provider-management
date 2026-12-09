<?php

namespace Tests\Unit;

use App\Models\Package;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Tests\TestCase;

class ModelHelpersTest extends TestCase
{
    public function test_package_formats_its_monthly_price_as_rupiah(): void
    {
        $package = new Package(['price_monthly' => 150000]);

        $this->assertSame('Rp 150.000', $package->formatted_price);
    }

    public function test_payment_formats_its_amount_as_rupiah(): void
    {
        $payment = new Payment(['amount' => 275000]);

        $this->assertSame('Rp 275.000', $payment->formatted_amount);
        $this->assertFalse($payment->isPaid());

        $payment->status = 'paid';

        $this->assertTrue($payment->isPaid());
    }

    public function test_subscription_is_overdue_only_when_active_and_past_its_end_date(): void
    {
        $overdue = new Subscription([
            'status' => 'active',
            'end_date' => now()->subDay()->toDateString(),
        ]);
        $stillRunning = new Subscription([
            'status' => 'active',
            'end_date' => now()->addDays(5)->toDateString(),
        ]);
        $paused = new Subscription([
            'status' => 'paused',
            'end_date' => now()->subDay()->toDateString(),
        ]);

        $this->assertTrue($overdue->isOverdue());
        $this->assertFalse($stillRunning->isOverdue());
        $this->assertFalse($paused->isOverdue());
        $this->assertTrue($overdue->isActive());
        $this->assertFalse($paused->isActive());
    }

    public function test_ticket_is_open_only_for_open_and_in_progress_statuses(): void
    {
        $this->assertTrue((new Ticket(['status' => 'open']))->isOpen());
        $this->assertTrue((new Ticket(['status' => 'in_progress']))->isOpen());
        $this->assertFalse((new Ticket(['status' => 'resolved']))->isOpen());
        $this->assertFalse((new Ticket(['status' => 'closed']))->isOpen());
    }

    public function test_user_role_helpers_match_the_role_column(): void
    {
        $admin = new User(['role' => 'admin']);
        $technician = new User(['role' => 'technician']);
        $customer = new User(['role' => 'customer']);

        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isTechnician());
        $this->assertTrue($technician->isTechnician());
        $this->assertTrue($customer->isCustomer());
        $this->assertTrue($admin->hasRole('admin', 'technician'));
        $this->assertFalse($customer->hasRole('admin', 'technician'));
    }
}
