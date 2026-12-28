<?php

namespace App\Filament\Pages;

use App\Enums\PaymentMethod;
use App\Filament\Clusters\StaffCluster;
use App\Models\StaffMember;
use App\Models\StaffSalaryPayment;
use App\Support\Staff\StaffSalaryCalculator;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StaffSalarySheet extends Page
{
    protected static ?string $cluster = StaffCluster::class;

    protected static ?string $navigationLabel = 'Salary';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?string $slug = 'salary';

    protected static ?string $title = 'Staff Salary';

    protected string $view = 'filament.pages.staff-salary';

    public string $month = '';

    public ?int $payingStaffId = null;

    public string $pay_amount = '';

    public string $pay_method = 'cash';

    public string $pay_date = '';

    public string $pay_reference = '';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('staff.view');
    }

    public function mount(): void
    {
        $this->month = now('Asia/Kolkata')->format('Y-m');
        $this->pay_date = now('Asia/Kolkata')->toDateString();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRows(): array
    {
        $calculator = app(StaffSalaryCalculator::class);
        [$from, $to] = $calculator->monthBounds($this->month);
        $rows = [];

        foreach (StaffMember::query()->where('is_active', true)->orderBy('name')->get() as $staff) {
            $calc = $calculator->forPeriod($staff, $from, $to);
            $rows[] = [
                'id' => $staff->id,
                'name' => $staff->name,
                'wage_type' => $staff->wage_type?->label(),
                'wage_amount' => (string) $staff->wage_amount,
                'days' => $calc['days'],
                'due' => $calc['due'],
                'paid' => $calc['paid'],
                'balance' => $calc['balance'],
            ];
        }

        return $rows;
    }

    public function startPay(int $staffId): void
    {
        $this->payingStaffId = $staffId;
        foreach ($this->getRows() as $row) {
            if ((int) $row['id'] === $staffId) {
                $this->pay_amount = (string) $row['balance'];
                break;
            }
        }
    }

    public function savePay(): void
    {
        abort_unless(Auth::user()?->can('staff.update') || Auth::user()?->can('staff.create'), 403);

        $staff = StaffMember::query()->findOrFail($this->payingStaffId);
        $calculator = app(StaffSalaryCalculator::class);
        [$from, $to] = $calculator->monthBounds($this->month);
        $calc = $calculator->forPeriod($staff, $from, $to);

        if ((float) $this->pay_amount <= 0) {
            throw ValidationException::withMessages(['pay_amount' => 'Enter a salary amount.']);
        }

        StaffSalaryPayment::query()->create([
            'staff_member_id' => $staff->id,
            'period_type' => $staff->wage_type?->value ?? 'monthly',
            'period_start' => $from,
            'period_end' => $to,
            'days_worked' => $calc['days'],
            'amount' => $this->pay_amount,
            'method' => $this->pay_method,
            'paid_on' => $this->pay_date,
            'reference' => $this->pay_reference ?: null,
            'created_by' => Auth::id(),
        ]);

        $this->payingStaffId = null;
        $this->pay_amount = '';
        $this->pay_reference = '';
        Notification::make()->title('Salary payment saved')->success()->send();
    }

    /**
     * @return array<string, string>
     */
    public function methodOptions(): array
    {
        return PaymentMethod::options();
    }
}
