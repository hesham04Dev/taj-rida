<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Students\Pages\ListStudents;
use App\Filament\Resources\Students\Pages\StudentSuraTracker;
use App\Models\Attendance;
use App\Models\Curriculum;
use App\Models\Memorization;
use App\Models\PageLog;
use App\Models\Student;
use App\Services\RecitationService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class QuickRecitation extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBolt;

    protected static ?string $navigationLabel = 'التسميع السريع';

    protected static ?string $title = 'التسميع السريع';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.quick-recitation';

    public function mount(): void
    {
        $user = auth()->user();

        if ($user && $user->role === 'teacher' && ! $user->selected_classroom_id) {
            $default = $user->defaultClassroom();

            if ($default) {
                $user->update(['selected_classroom_id' => $default->id]);
            }
        }
    }

    protected function getHeaderActions(): array
    {
        $user = auth()->user();
        $actions = [];

        if ($user && $user->role === 'teacher') {
            $actions[] = Action::make('select_classroom')
                ->label(fn () => auth()->user()->selectedClassroom?->name ?? 'اختر الحلقة')
                ->icon('heroicon-o-academic-cap')
                ->color('gray')
                ->modalHeading('اختيار الحلقة')
                ->modalWidth('sm')
                ->fillForm(fn () => ['classroom_id' => auth()->user()->selected_classroom_id])
                ->form([
                    Select::make('classroom_id')
                        ->label('الحلقة')
                        ->options(fn () => auth()->user()->classrooms()->pluck('classrooms.name', 'classrooms.id'))
                        ->required()
                        ->searchable(),
                ])
                ->action(function (array $data) {
                    auth()->user()->update(['selected_classroom_id' => $data['classroom_id']]);

                    Notification::make()
                        ->title('تم تغيير الحلقة بنجاح')
                        ->success()
                        ->send();

                    $this->redirect(static::getUrl());
                });
        }

        $actions[] = Action::make('students_list')
            ->label('قائمة التلاميذ')
            ->icon('heroicon-o-users')
            ->color('gray')
            ->url(fn () => ListStudents::getUrl());

        return $actions;
    }

    /**
     * All 30 Ajzaa for the bottom-sheet Juz switcher.
     *
     * @return array<int, array{id: int, number: int, name: string}>
     */
    public function getJuzListProperty(): array
    {
        return Curriculum::orderBy('number')
            ->get(['id', 'number', 'name'])
            ->map(fn (Curriculum $c) => [
                'id' => $c->id,
                'number' => $c->number,
                'name' => $c->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Students in the active teacher/classroom scope with today's status & active Juz (zero N+1).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getStudentCardsProperty(): Collection
    {
        $today = Carbon::today()->toDateString();
        $students = Student::query()->orderBy('name')->get();

        if ($students->isEmpty()) {
            return collect();
        }

        $studentIds = $students->pluck('id')->all();
        $curriculums = Curriculum::orderBy('number')->get()->keyBy('id');
        $defaultJuz = $curriculums->firstWhere('number', 30) ?? $curriculums->first();

        // 1. Today's attendance in one query
        $presentIds = Attendance::whereIn('student_id', $studentIds)
            ->whereDate('date', $today)
            ->where('is_present', true)
            ->pluck('student_id')
            ->flip();

        // 2. Today's page logs in one query
        $todayLogsByStudent = PageLog::whereIn('student_id', $studentIds)
            ->whereDate('date', $today)
            ->orderByDesc('id')
            ->get()
            ->groupBy('student_id');

        // 3. Most recent PageLog per student (single query via subquery)
        $latestLogIds = PageLog::whereIn('student_id', $studentIds)
            ->selectRaw('MAX(id) as max_id')
            ->groupBy('student_id')
            ->pluck('max_id');

        $latestLogsByStudent = $latestLogIds->isNotEmpty()
            ? PageLog::whereIn('id', $latestLogIds)->get()->keyBy('student_id')
            : collect();

        // 4. Most recently updated Memorization per student (fallback for active Juz)
        $latestMemsByStudent = Memorization::whereIn('student_id', $studentIds)
            ->orderByDesc('updated_at')
            ->get()
            ->unique('student_id')
            ->keyBy('student_id');

        return $students->map(function (Student $student) use (
            $curriculums,
            $defaultJuz,
            $presentIds,
            $todayLogsByStudent,
            $latestLogsByStudent,
            $latestMemsByStudent
        ) {
            $todayLogs = $todayLogsByStudent->get($student->id, collect());
            $latestLog = $latestLogsByStudent->get($student->id);
            $latestMem = $latestMemsByStudent->get($student->id);

            $activeJuzId = $latestLog?->curriculum_id
                ?? $latestMem?->curriculum_id
                ?? $defaultJuz?->id;

            $activeJuz = $curriculums->get($activeJuzId) ?? $defaultJuz;

            $lastChildren = $latestLog?->children ?? [];
            $lastSummary = null;
            if (! empty($lastChildren)) {
                $preview = array_slice($lastChildren, -2);
                $lastSummary = implode('، ', $preview);
                if (count($lastChildren) > 2) {
                    $lastSummary = '... '.$lastSummary;
                }
            }

            $todayCount = (int) $todayLogs->sum('count');

            return [
                'id' => $student->id,
                'name' => $student->name,
                'is_present' => $presentIds->has($student->id),
                'done_today' => $todayLogs->isNotEmpty(),
                'today_count' => $todayCount,
                'active_juz_id' => $activeJuz?->id,
                'active_juz_name' => $activeJuz?->name ?? 'لم يبدأ',
                'last_summary' => $lastSummary,
                'last_grade' => $latestLog?->grade,
                'tracker_url' => StudentSuraTracker::getUrl(['record' => $student->id]),
            ];
        });
    }

    /**
     * Toggle today's attendance directly from the student card.
     */
    public function toggleAttendance(int $studentId): bool
    {
        $student = Student::findOrFail($studentId);

        $attendance = Attendance::firstOrNew([
            'student_id' => $student->id,
            'date' => Carbon::today(),
        ]);

        $attendance->is_present = ! $attendance->exists || ! $attendance->is_present;
        $attendance->save();

        return (bool) $attendance->is_present;
    }

    /**
     * Load the student's active (or requested) Juz state for the Alpine bottom sheet.
     *
     * @return array<string, mixed>
     */
    public function loadStudentJuz(int $studentId, ?int $curriculumId = null): array
    {
        $student = Student::findOrFail($studentId);

        if (! $curriculumId) {
            $latestLog = PageLog::where('student_id', $student->id)
                ->orderByDesc('date')
                ->orderByDesc('id')
                ->first();

            $curriculumId = $latestLog?->curriculum_id
                ?? Memorization::where('student_id', $student->id)->latest('updated_at')->value('curriculum_id')
                ?? Curriculum::where('number', 30)->value('id')
                ?? Curriculum::orderBy('number')->value('id');
        }

        $juz = Curriculum::findOrFail($curriculumId);

        $state = app(RecitationService::class)->getJuzStateForStudent($student, $juz);

        return array_merge($state, [
            'student_id' => $student->id,
            'student_name' => $student->name,
            'tracker_url' => StudentSuraTracker::getUrl(['record' => $student->id]),
        ]);
    }

    /**
     * Persist recitation from the Alpine bottom sheet in a single Livewire round-trip.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, message: string, points?: int}
     */
    public function saveRecitation(array $payload): array
    {
        $student = Student::findOrFail((int) ($payload['student_id'] ?? 0));
        $juz = Curriculum::findOrFail((int) ($payload['curriculum_id'] ?? 0));

        $result = app(RecitationService::class)->recordForJuz($student, $juz, [
            'type' => (string) ($payload['type'] ?? 'memorization'),
            'grade' => (string) ($payload['grade'] ?? 'ممتاز'),
            'selected_children' => array_values((array) ($payload['selected_children'] ?? [])),
            'is_no_points' => (bool) ($payload['is_no_points'] ?? false),
            'is_need_rememorisation' => (bool) ($payload['is_need_rememorisation'] ?? false),
            'is_need_revision' => (bool) ($payload['is_need_revision'] ?? false),
            'last_test_name' => $payload['last_test_name'] ?? null,
        ]);

        if ($result['status'] === 'empty') {
            Notification::make()
                ->title($result['message'])
                ->warning()
                ->send();

            return ['ok' => false, 'message' => $result['message']];
        }

        // Auto-mark student present today when logging an actual recitation
        if ($result['status'] === 'saved') {
            Attendance::updateOrCreate(
                ['student_id' => $student->id, 'date' => Carbon::today()],
                ['is_present' => true]
            );
        }

        $notification = Notification::make()->title($result['message']);
        if ($result['status'] === 'flagged') {
            $notification->warning()->send();
        } else {
            $notification->success()->send();
        }

        return [
            'ok' => true,
            'message' => $result['message'],
            'points' => $result['points'],
        ];
    }
}