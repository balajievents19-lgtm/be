<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\StaffAttendanceStatus;
use App\Enums\StaffWageType;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Models\User;
use App\Models\Vendor;
use App\Support\Billing\DirectInvoiceCreator;
use App\Support\Billing\PayableBillService;
use App\Support\Rbac\AdminModules;
use App\Support\Staff\StaffSalaryCalculator;
use Database\Seeders\RBACSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesWebsiteContent;
use Tests\TestCase;

class AccountsStaffModuleTest extends TestCase
{
    use CreatesWebsiteContent;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RBACSeeder::class);
        $this->seedSettings([
            'company_tagline' => 'Trusted wedding & event management in Rajasthan',
            'phone' => '+91-9672155556',
            'whatsapp' => '+91-9672155556',
            'email' => 'balajievents19@gmail.com',
            'address' => 'Jhunjhunu, Rajasthan, India',
        ]);
    }

    public function test_direct_bill_can_be_generated_without_an_estimate(): void
    {
        $admin = $this->superAdmin();
        $invoice = app(DirectInvoiceCreator::class)->create([
            'customer_name' => 'Walk-in Customer',
            'customer_mobile' => '9672155556',
            'invoice_date' => '2026-12-28',
            'event_name' => 'Reception',
            'lines' => [
                ['name' => 'Stage décor', 'qty' => 2, 'rate' => 5000],
            ],
            'discount_amount' => 0,
            'additional_charges' => 0,
            'tax_rate' => 0,
        ], $admin);

        $this->assertNull($invoice->source_estimate_id);
        $this->assertSame('10000.00', (string) $invoice->grand_total);
        $this->assertSame('10000.00', (string) $invoice->remaining_balance);
        $this->assertCount(1, $invoice->lines);
    }

    public function test_payable_bill_payment_reduces_balance(): void
    {
        $admin = $this->superAdmin();
        $vendor = Vendor::query()->create(['name' => 'Flower Vendor', 'is_active' => true]);
        $service = app(PayableBillService::class);
        $bill = $service->create([
            'vendor_id' => $vendor->id,
            'bill_date' => '2026-12-28',
            'amount' => '8000',
            'description' => 'Garlands',
        ], $admin);

        $service->recordPayment($bill, [
            'amount' => '3000',
            'method' => PaymentMethod::Cash->value,
            'payment_date' => '2026-12-28',
        ], $admin);

        $bill->refresh();
        $this->assertSame('3000.00', (string) $bill->paid_amount);
        $this->assertSame('5000.00', (string) $bill->balance);
        $this->assertSame('partial', $bill->status->value);
    }

    public function test_daily_and_monthly_salary_are_calculated_from_attendance(): void
    {
        $daily = StaffMember::query()->create([
            'name' => 'Daily Labour',
            'wage_type' => StaffWageType::Daily,
            'wage_amount' => '500',
            'is_active' => true,
        ]);
        $monthly = StaffMember::query()->create([
            'name' => 'Permanent Staff',
            'wage_type' => StaffWageType::Monthly,
            'wage_amount' => '15000',
            'is_active' => true,
        ]);

        StaffAttendance::query()->create([
            'staff_member_id' => $daily->id,
            'work_date' => '2026-12-01',
            'status' => StaffAttendanceStatus::Present,
        ]);
        StaffAttendance::query()->create([
            'staff_member_id' => $daily->id,
            'work_date' => '2026-12-02',
            'status' => StaffAttendanceStatus::HalfDay,
        ]);
        StaffAttendance::query()->create([
            'staff_member_id' => $monthly->id,
            'work_date' => '2026-12-01',
            'status' => StaffAttendanceStatus::Present,
        ]);

        $calculator = app(StaffSalaryCalculator::class);
        $dailyRow = $calculator->forPeriod($daily, '2026-12-01', '2026-12-31');
        $monthlyRow = $calculator->forPeriod($monthly, '2026-12-01', '2026-12-31');

        $this->assertSame('1.50', $dailyRow['days']);
        $this->assertSame('750.00', $dailyRow['due']);
        $this->assertSame('1.00', $monthlyRow['days']);
        $this->assertSame('15000.00', $monthlyRow['due']);
    }

    public function test_super_admin_receives_staff_permissions(): void
    {
        $admin = $this->superAdmin();
        $this->assertTrue($admin->can('staff.view'));
        $this->assertTrue($admin->can('staff.create'));
        $this->assertContains('staff.view', AdminModules::allPermissions());
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create(['email' => 'accounts.admin@balaji.test']);
        $user->assignRole(AdminModules::ROLE_SUPER_ADMIN);

        return $user;
    }
}
