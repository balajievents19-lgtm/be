<?php

namespace App\Filament\Pages;

use App\Enums\StaffAttendanceStatus;
use App\Filament\Clusters\StaffCluster;
use App\Models\StaffAttendance;
use App\Models\StaffMember;
use App\Support\Analytics\AnalyticsClock;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class StaffAttendanceBoard extends Page
{
    protected static ?string $cluster = StaffCluster::class;

    protected static ?string $navigationLabel = 'Attendance';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $slug = 'attendance';

    protected static ?string $title = 'Daily Attendance';

    protected string $view = 'filament.pages.staff-attendance';

    public string $work_date = '';

    /** @var array<int, array<string, string|null>> */
    public array $rows = [];

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('staff.view');
    }

    public function mount(): void
    {
        $this->work_date = AnalyticsClock::today();
        $this->loadRows();
    }

    public function updatedWorkDate(): void
    {
        $this->loadRows();
    }

    public function loadRows(): void
    {
        $existing = StaffAttendance::query()
            ->whereDate('work_date', $this->work_date)
            ->get()
            ->keyBy('staff_member_id');

        $this->rows = [];
        foreach (StaffMember::query()->where('is_active', true)->orderBy('name')->get() as $staff) {
            $row = $existing->get($staff->id);
            $this->rows[$staff->id] = [
                'name' => $staff->name,
                'status' => $row?->status?->value ?? StaffAttendanceStatus::Present->value,
                'in_time' => $row?->in_time,
                'out_time' => $row?->out_time,
                'notes' => $row?->notes,
            ];
        }
    }

    public function save(): void
    {
        abort_unless(Auth::user()?->can('staff.update') || Auth::user()?->can('staff.create'), 403);

        foreach ($this->rows as $staffId => $row) {
            StaffAttendance::query()->updateOrCreate(
                [
                    'staff_member_id' => $staffId,
                    'work_date' => $this->work_date,
                ],
                [
                    'status' => $row['status'] ?: StaffAttendanceStatus::Present->value,
                    'in_time' => $row['in_time'] ?: null,
                    'out_time' => $row['out_time'] ?: null,
                    'notes' => $row['notes'] ?: null,
                    'marked_by' => Auth::id(),
                ]
            );
        }

        Notification::make()->title('Attendance saved')->success()->send();
        $this->loadRows();
    }

    /**
     * @return array<string, string>
     */
    public function statusOptions(): array
    {
        return StaffAttendanceStatus::options();
    }
}
