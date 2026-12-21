<?php

namespace App\Services;

use App\Enums\MemorizationType;
use App\Models\Curriculum;
use App\Models\Memorization;
use App\Models\PageLog;
use App\Models\PointTransaction;
use App\Models\Setting;
use App\Models\Student;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;

class RecitationService
{
    /**
     * Record a recitation/revision/test or rememorization/revision flag for selected children in a Juz.
     *
     * @param  array{
     *     type?: string,
     *     grade?: string|null,
     *     selected_children: array<string>,
     *     is_no_points?: bool,
     *     is_need_rememorisation?: bool,
     *     is_need_revision?: bool,
     *     last_test_name?: string|null,
     * }  $data
     * @return array{
     *     status: 'saved'|'flagged'|'empty',
     *     points: int,
     *     selected_count: int,
     *     message: string,
     *     page_log: PageLog|null,
     * }
     */
    public function recordForJuz(Student $student, Curriculum $juz, array $data): array
    {
        $selectedLabels = $data['selected_children'] ?? [];
        [$selectedCount, $totalPagesEquivalent, $validLabels] = $this->resolvePageInfo($juz, $selectedLabels);

        if ($selectedCount === 0) {
            return [
                'status' => 'empty',
                'points' => 0,
                'selected_count' => 0,
                'message' => 'يرجى اختيار صفحة أو سورة واحدة على الأقل',
                'page_log' => null,
            ];
        }

        $isNeedRememorisation = (bool) ($data['is_need_rememorisation'] ?? false);
        $isNeedRevision = (bool) ($data['is_need_revision'] ?? false);

        return DB::transaction(function () use (
            $student,
            $juz,
            $data,
            $validLabels,
            $selectedCount,
            $totalPagesEquivalent,
            $isNeedRememorisation,
            $isNeedRevision
        ) {
            $memorization = Memorization::firstOrNew([
                'student_id' => $student->id,
                'curriculum_id' => $juz->id,
            ]);

            if ($isNeedRememorisation || $isNeedRevision) {
                if ($isNeedRememorisation) {
                    $memorization->is_need_rememorisation = true;
                    $memorization->needs_rememorisation_children = array_values(array_unique(
                        array_merge($memorization->needs_rememorisation_children ?? [], $validLabels)
                    ));
                }

                if ($isNeedRevision) {
                    $memorization->is_need_revision = true;
                    $memorization->needs_revision_children = array_values(array_unique(
                        array_merge($memorization->needs_revision_children ?? [], $validLabels)
                    ));
                }

                $memorization->save();

                $label = $isNeedRememorisation && $isNeedRevision
                    ? 'إعادة الحفظ والمراجعة'
                    : ($isNeedRememorisation ? 'إعادة الحفظ' : 'المراجعة');

                return [
                    'status' => 'flagged',
                    'points' => 0,
                    'selected_count' => $selectedCount,
                    'message' => "تم تحديد الصفحات لـ{$label}",
                    'page_log' => null,
                ];
            }

            $type = $data['type'] ?? 'memorization';
            $grade = $data['grade'] ?? 'ممتاز';
            $childrenTotal = count($juz->children ?? []);

            if (in_array($type, ['memorization', 'serd'], true)) {
                $memorization->type = $type === 'serd' ? MemorizationType::Serd : MemorizationType::Regular;
                $rememorizeChildren = array_values(array_diff(
                    $memorization->needs_rememorisation_children ?? [],
                    $validLabels
                ));
                $memorization->needs_rememorisation_children = $rememorizeChildren;
                if (empty($rememorizeChildren)) {
                    $memorization->is_need_rememorisation = false;
                }

                $memorization->memorization_degree = $grade;
                $memorization->memorized_pages = ($memorization->memorized_pages ?? 0) + $selectedCount;
                if ($childrenTotal > 0 && $memorization->memorized_pages >= $childrenTotal) {
                    $memorization->memorization_repetition = ($memorization->memorization_repetition ?? 0) + 1;
                }
            } elseif ($type === 'revision') {
                $revisionChildren = array_values(array_diff(
                    $memorization->needs_revision_children ?? [],
                    $validLabels
                ));
                $memorization->needs_revision_children = $revisionChildren;
                if (empty($revisionChildren)) {
                    $memorization->is_need_revision = false;
                }

                $memorization->revision_degree = $grade;
                if ($childrenTotal > 0 && $selectedCount >= $childrenTotal) {
                    $memorization->revision_repetition = ($memorization->revision_repetition ?? 0) + 1;
                }
            } elseif ($type === 'test') {
                $memorization->test_grade = $grade;
                if ($childrenTotal > 0 && $selectedCount >= $childrenTotal) {
                    $memorization->test_counts = ($memorization->test_counts ?? 0) + 1;
                }
            }

            if (! empty($data['last_test_name'])) {
                $memorization->last_test_name = $data['last_test_name'];
            }

            $memorization->save();

            $logData = array_merge($data, [
                'type' => $type,
                'grade' => $grade,
                'children' => $validLabels,
                'total_points_multiplier' => $totalPagesEquivalent,
                'selected_count' => $selectedCount,
            ]);

            $pageLog = $this->createPageLog($logData, $memorization);
            $points = $this->createPointTransaction($memorization, $logData, $pageLog);

            $unit = $juz->number === 30 ? 'سورة' : 'صفحة';
            $pointsText = $points > 0 ? " (+{$points} نقطة)" : '';

            return [
                'status' => 'saved',
                'points' => $points,
                'selected_count' => $selectedCount,
                'message' => "تم تسجيل {$selectedCount} {$unit} للطالب {$student->name}{$pointsText}",
                'page_log' => $pageLog,
            ];
        });
    }

    /**
     * Record full-Juz bulk logs for multiple curriculum IDs (used by StudentSuraTracker).
     *
     * @param  array<int>  $curriculumIds
     */
    public function recordBulkJuz(Student $student, array $curriculumIds, array $data): array
    {
        $isNeedRememorisation = (bool) ($data['is_need_rememorisation'] ?? false);
        $isNeedRevision = (bool) ($data['is_need_revision'] ?? false);
        $isFlagOnly = $isNeedRememorisation || $isNeedRevision;

        $juzList = Curriculum::whereIn('id', $curriculumIds)->orderBy('number')->get();

        DB::transaction(function () use ($student, $juzList, $data, $isNeedRememorisation, $isNeedRevision, $isFlagOnly) {
            foreach ($juzList as $juz) {
                $allChildren = $juz->children ?? [];
                $selectedLabels = collect($allChildren)->pluck('label')->values()->all();

                if ($isFlagOnly) {
                    $this->recordForJuz($student, $juz, [
                        'selected_children' => $selectedLabels,
                        'is_need_rememorisation' => $isNeedRememorisation,
                        'is_need_revision' => $isNeedRevision,
                    ]);

                    continue;
                }

                $memorization = Memorization::firstOrNew([
                    'student_id' => $student->id,
                    'curriculum_id' => $juz->id,
                ]);

                $childrenCount = count($allChildren);
                $totalPagesEquivalent = (float) collect($allChildren)->sum('points_multiplier');
                $type = $data['type'] ?? 'memorization';
                $grade = $data['grade'] ?? 'ممتاز';

                $memorization->memorized_pages = $childrenCount;

                if (in_array($type, ['memorization', 'serd'], true)) {
                    $memorization->type = $type === 'serd' ? MemorizationType::Serd : MemorizationType::Regular;
                    $memorization->needs_rememorisation_children = [];
                    $memorization->is_need_rememorisation = false;
                    $memorization->memorization_degree = $grade;
                    $memorization->memorization_repetition = ($memorization->memorization_repetition ?? 0) + 1;
                } elseif ($type === 'revision') {
                    $memorization->needs_revision_children = [];
                    $memorization->is_need_revision = false;
                    $memorization->revision_degree = $grade;
                    $memorization->revision_repetition = ($memorization->revision_repetition ?? 0) + 1;
                } elseif ($type === 'test') {
                    $memorization->test_grade = $grade;
                    $memorization->test_counts = ($memorization->test_counts ?? 0) + 1;
                }

                if (! empty($data['last_test_name'])) {
                    $memorization->last_test_name = $data['last_test_name'];
                }

                $memorization->save();

                $logData = array_merge($data, [
                    'type' => $type,
                    'grade' => $grade,
                    'children' => $selectedLabels,
                    'total_points_multiplier' => $totalPagesEquivalent,
                    'selected_count' => $childrenCount,
                ]);

                $pageLog = $this->createPageLog($logData, $memorization);
                $this->createPointTransaction($memorization, $logData, $pageLog);
            }
        });

        $label = $isNeedRememorisation && $isNeedRevision
            ? 'إعادة الحفظ والمراجعة'
            : ($isNeedRememorisation ? 'إعادة الحفظ' : ($isNeedRevision ? 'المراجعة' : null));

        return [
            'is_flag_only' => $isFlagOnly,
            'message' => $label ? "تم تحديد الأجزاء لـ{$label}" : 'تم تسجيل الإنجاز بنجاح',
        ];
    }

    /**
     * Build the per-child visual state for a student inside a specific Juz.
     *
     * @return array{
     *     juz_id: int,
     *     juz_number: int,
     *     juz_name: string,
     *     unit: string,
     *     next_label: string|null,
     *     memorized_count: int,
     *     total_count: int,
     *     children: array<int, array{
     *         label: string,
     *         dot: string|null,
     *         grade: string|null,
     *         log_type: string|null,
     *         needs_rememorisation: bool,
     *         needs_revision: bool,
     *         is_done: bool,
     *     }>
     * }
     */
    public function getJuzStateForStudent(Student $student, Curriculum $juz): array
    {
        $memorization = Memorization::where('student_id', $student->id)
            ->where('curriculum_id', $juz->id)
            ->first();

        $pageLogs = PageLog::where('student_id', $student->id)
            ->where('curriculum_id', $juz->id)
            ->whereIn('type', ['memorization', 'revision'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->get();

        // Map each child label to its latest log in O(N)
        $latestByLabel = [];
        foreach ($pageLogs as $log) {
            foreach ($log->children ?? [] as $label) {
                if (! isset($latestByLabel[$label])) {
                    $latestByLabel[$label] = $log;
                }
            }
        }

        $needsRemem = array_flip($memorization?->needs_rememorisation_children ?? []);
        $needsRev = array_flip($memorization?->needs_revision_children ?? []);

        $children = [];
        $doneCount = 0;
        $firstUnlogged = null;
        $lastLoggedIndex = -1;

        $rawChildren = array_values($juz->children ?? []);

        foreach ($rawChildren as $idx => $child) {
            $label = (string) ($child['label'] ?? '');
            $latestLog = $latestByLabel[$label] ?? null;

            $dot = null;
            $grade = null;
            $logType = null;
            $isDone = false;

            if ($latestLog) {
                $isDone = true;
                $doneCount++;
                $lastLoggedIndex = $idx;
                $grade = $latestLog->grade;
                $logType = $latestLog->type;

                if ($latestLog->type === 'revision') {
                    if ($latestLog->grade === 'ممتاز') {
                        $dot = '#32CD32';
                    } elseif (in_array($latestLog->grade, ['جيد جدا', 'جيد'], true)) {
                        $dot = '#059669';
                    } else {
                        $dot = '#fbbf24';
                    }
                } else {
                    if ($latestLog->grade === 'ممتاز') {
                        $dot = '#38bdf8';
                    } elseif (in_array($latestLog->grade, ['جيد جدا', 'جيد'], true)) {
                        $dot = '#6366f1';
                    } elseif ($latestLog->grade) {
                        $dot = '#fbbf24';
                    } else {
                        $dot = '#94a3b8';
                    }
                }
            } elseif ($firstUnlogged === null) {
                $firstUnlogged = $label;
            }

            $children[] = [
                'label' => $label,
                'dot' => $dot,
                'grade' => $grade,
                'log_type' => $logType,
                'needs_rememorisation' => isset($needsRemem[$label]),
                'needs_revision' => isset($needsRev[$label]),
                'is_done' => $isDone,
            ];
        }

        // Prefer the item right after the last logged item if it's unlogged; otherwise the first unlogged item
        $nextLabel = null;
        if ($lastLoggedIndex >= 0 && isset($children[$lastLoggedIndex + 1]) && ! $children[$lastLoggedIndex + 1]['is_done']) {
            $nextLabel = $children[$lastLoggedIndex + 1]['label'];
        } else {
            $nextLabel = $firstUnlogged;
        }

        return [
            'juz_id' => $juz->id,
            'juz_number' => $juz->number,
            'juz_name' => $juz->name,
            'unit' => $juz->number === 30 ? 'سورة' : 'صفحة',
            'next_label' => $nextLabel,
            'memorized_count' => $doneCount,
            'total_count' => count($children),
            'children' => $children,
        ];
    }

    /**
     * @param  array<string>  $selectedLabels
     * @return array{int, float, array<string>}
     */
    public function resolvePageInfo(Curriculum $juz, array $selectedLabels): array
    {
        if (empty($selectedLabels)) {
            return [0, 0.0, []];
        }

        $selected = collect($juz->children ?? [])->whereIn('label', $selectedLabels);

        if ($selected->isEmpty()) {
            return [0, 0.0, []];
        }

        return [
            $selected->count(),
            (float) $selected->sum('points_multiplier'),
            $selected->pluck('label')->values()->all(),
        ];
    }

    protected function createPageLog(array $data, Memorization $memorization): PageLog
    {
        $pageLog = new PageLog([
            'student_id' => $memorization->student_id,
            'curriculum_id' => $memorization->curriculum_id,
            'type' => in_array($data['type'], ['memorization', 'serd'], true) ? 'memorization' : $data['type'],
            'grade' => $data['grade'] ?? null,
            'children' => $data['children'] ?? [],
            'count' => $data['selected_count'] ?? count($data['children'] ?? []),
            'weighted_pages' => $data['total_points_multiplier'] ?? null,
            'date' => Date::now()->format('Y-m-d'),
        ]);

        $pageLog->saveQuietly();

        return $pageLog;
    }

    protected function createPointTransaction(Memorization $memorization, array $data, ?PageLog $pageLog = null): int
    {
        $isNoPoints = (bool) ($data['is_no_points'] ?? false);
        $type = $data['type'];

        $setting = Setting::where('key', 'points_per_page_'.$type)->first();
        $pointsPerPage = $setting ? (float) $setting->value : 0.0;

        $grade = $data['grade'] ?? 'ممتاز';
        $gradeSettingKey = match ($grade) {
            'ممتاز' => 'grade_excellent_percent',
            'جيد جدا' => 'grade_very_good_percent',
            'جيد' => 'grade_good_percent',
            'مقبول' => 'grade_acceptable_percent',
            'ضعيف' => 'grade_weak_percent',
            default => 'grade_excellent_percent',
        };

        $gradePercentSetting = Setting::where('key', $gradeSettingKey)->first();
        $gradePercent = $gradePercentSetting ? (int) $gradePercentSetting->value : match ($grade) {
            'ممتاز' => 100,
            'جيد جدا' => 75,
            'جيد' => 50,
            'مقبول' => 25,
            'ضعيف' => 0,
            default => 100,
        };

        $isRepetition = false;
        $repetitionPercent = 100;

        if (in_array($type, ['memorization', 'serd'], true) && (($memorization->memorization_repetition ?? 0) > 1)) {
            $isRepetition = true;
            $rePercentSetting = Setting::where('key', 're_memorization_percent')->first();
            $repetitionPercent = $rePercentSetting ? (int) $rePercentSetting->value : 50;
        } elseif ($type === 'revision' && (($memorization->revision_repetition ?? 0) > 1)) {
            $isRepetition = true;
            $rePercentSetting = Setting::where('key', 're_revision_percent')->first();
            $repetitionPercent = $rePercentSetting ? (int) $rePercentSetting->value : 50;
        }

        $totalPagesEquivalent = (float) ($data['total_points_multiplier'] ?? 0.0);
        $studentMultiplier = (float) ($memorization->student->points_multiplier ?? 1.0);
        $selectedCount = (int) ($data['selected_count'] ?? 0);
        $totalPoints = 0;

        $juz = $memorization->curriculum;
        $typeLabel = match ($type) {
            'serd' => 'سرد',
            'memorization' => 'تسميع',
            'revision' => 'مراجعة',
            'test' => 'اختبار',
            default => __($type),
        };

        $reason = $typeLabel.' '.$juz->name;
        $children = $data['children'] ?? [];
        $juzChildrenCount = count($juz->children ?? []);

        if (! empty($children) && count($children) < $juzChildrenCount) {
            $reason .= ' ('.implode('، ', $children).')';
        }

        if ($isRepetition) {
            $reason .= ' (إعادة)';
        }

        if ($type === 'test' && ! empty($memorization->last_test_name)) {
            $reason .= ' ('.$memorization->last_test_name.')';
        }

        if (! $isNoPoints && $selectedCount > 0) {
            $basePoints = $totalPagesEquivalent * $pointsPerPage * $studentMultiplier;
            $gradeScaled = $basePoints * ($gradePercent / 100.0);
            $totalPoints = (int) round($gradeScaled * ($repetitionPercent / 100.0));
        } elseif ($isNoPoints) {
            $reason .= ' (بدون نقاط)';
        }

        PointTransaction::create([
            'student_id' => $memorization->student_id,
            'teacher_id' => auth()->id() ?? 1,
            'amount' => $totalPoints,
            'reason' => $reason,
            'curriculum_id' => $memorization->curriculum_id,
            'page_log_id' => $pageLog?->id,
        ]);

        return $totalPoints;
    }
}