<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\StaffCluster;
use App\Filament\Resources\StaffMembers\StaffMemberResource;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Estimates\EstimateMoney;
use App\Support\Staff\StaffSalaryCalculator;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class StaffDashboard extends Page
{
    protected static ?string $cluster = StaffCluster::class;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'dashboard';

    protected static ?string $title = 'Staff Dashboard';

    protected string $view = 'filament.pages.staff-dashboard';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('staff.view');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('addStaff')
                ->label('Add Staff')
                ->url(StaffMemberResource::getUrl('create'))
                ->visible(fn (): bool => Auth::user()?->can('staff.create') ?? false),
            Action::make('attendance')
                ->label('Mark Attendance')
                ->url(StaffAttendanceBoard::getUrl()),
            Action::make('salary')
                ->label('Salary Sheet')
                ->url(StaffSalarySheet::getUrl()),
        ];
    }

    /**
     * @return list<array{label: string, url: string}>
     */
    public function getShortcuts(): array
    {
        return [
            ['label' => 'Staff', 'url' => StaffMemberResource::getUrl()],
            ['label' => 'Attendance', 'url' => StaffAttendanceBoard::getUrl()],
            ['label' => 'Salary', 'url' => StaffSalarySheet::getUrl()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function getStats(): array
    {
        $today = AnalyticsClock::today();
        $present = StaffAttendance::query()->whereDate('work_date', $today)->where('status', 'present')->count();
        $half = StaffAttendance::query()->whereDate('work_date', $today)->where('status', 'half_day')->count();
        $absent = StaffAttendance::query()->whereDate('work_date', $today)->where('status', 'absent')->count();

        $calculator = app(StaffSalaryCalculator::class);
        [$from, $to] = $calculator->monthBounds();
        $due = '0.00';
        $paid = '0.00';
        foreach (StaffMember::query()->where('is_active', true)->get() as $staff) {
            $row = $calculator->forPeriod($staff, $from, $to);
            $due = EstimateMoney::add($due, $row['due']);
            $paid = EstimateMoney::add($paid, $row['paid']);
        }

        return [
            'Active staff' => (string) StaffMember::query()->where('is_active', true)->count(),
            'Present today' => (string) $present,
            'Half day today' => (string) $half,
            'Absent today' => (string) $absent,
            'Salary due this month' => $due,
            'Salary paid this month' => $paid,
        ];
    }
}
