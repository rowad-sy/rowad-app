<?php

namespace Database\Seeders;

use App\Models\Admin\Center;
use App\Models\Admin\MediaPlan;
use App\Models\Admin\MediaPlanEvent;
use App\Models\Admin\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class MediaPlanDemoSeeder extends Seeder
{
    public function run(): void
    {
        $centers = Center::query()->orderBy('id')->take(3)->get();
        $projects = Project::query()->orderBy('id')->take(2)->get();

        if ($centers->count() < 3 || $projects->count() < 2) {
            throw new RuntimeException('يتطلب Seed الخطط الإعلامية وجود 3 مراكز ومشروعين على الأقل. لم تُنشأ أي بيانات.');
        }

        $creatorId = User::query()->where('type', 'super-admin')->value('id')
            ?? User::query()->where('is_active', true)->value('id');
        $month = now()->startOfMonth();
        $monthTag = $month->format('Y-m');
        [$centerA, $centerB, $centerC] = $centers->all();
        [$projectA, $projectB] = $projects->all();

        $multiCenterDayA = $this->freeDate($month, (int) $centerA->id);
        $multiCenterDayB = $this->freeDate($month, (int) $centerB->id);
        $draftDay = $this->freeDate($month, (int) $centerA->id, [$multiCenterDayA]);
        $approvedDay = $this->freeDate($month, (int) $centerB->id, [$multiCenterDayB]);
        $conflictDay = $this->freeDate($month, (int) $centerC->id);

        $multiCenter = $this->newPlan(
            tag: "[MEDIA-CALENDAR-DEMO:{$monthTag}] حزمة متعددة المراكز",
            month: $month,
            centers: [$centerA, $centerB],
            project: $projectA,
            creatorId: $creatorId,
            status: 'simple_review',
        );
        $this->addEventsOnce($multiCenter, [
            $this->event((int) $centerA->id, $multiCenterDayA, '09:00', '10:00', 'تجريبي — لقاء مشروع بالمركز الأول'),
            $this->event((int) $centerB->id, $multiCenterDayB, '11:00', '12:00', 'تجريبي — نشاط مشروع بالمركز الثاني'),
        ]);

        $draft = $this->newPlan(
            tag: "[MEDIA-CALENDAR-DEMO:{$monthTag}] مسودة قابلة للاستكمال",
            month: $month,
            centers: [$centerA],
            project: $projectB,
            creatorId: $creatorId,
            status: 'simple_draft',
        );
        $this->addEventsOnce($draft, [
            $this->event((int) $centerA->id, $draftDay, '10:00', '11:00', 'تجريبي — فعالية في مسودة'),
        ]);

        $conflictOne = $this->newPlan(
            tag: "[MEDIA-CALENDAR-DEMO:{$monthTag}] تعارض مشروع أول",
            month: $month,
            centers: [$centerC],
            project: $projectA,
            creatorId: $creatorId,
            status: 'simple_review',
        );
        $this->addEventsOnce($conflictOne, [
            $this->event((int) $centerC->id, $conflictDay, '13:00', '14:00', 'تجريبي — موعد متعارض 1'),
        ]);

        $conflictTwo = $this->newPlan(
            tag: "[MEDIA-CALENDAR-DEMO:{$monthTag}] تعارض مشروع ثان",
            month: $month,
            centers: [$centerC],
            project: $projectB,
            creatorId: $creatorId,
            status: 'simple_review',
        );
        $this->addEventsOnce($conflictTwo, [
            $this->event((int) $centerC->id, $conflictDay, '13:30', '14:30', 'تجريبي — موعد متعارض 2'),
        ]);

        $adjacent = $this->newPlan(
            tag: "[MEDIA-CALENDAR-DEMO:{$monthTag}] موعد متتابع",
            month: $month,
            centers: [$centerC],
            project: $projectA,
            creatorId: $creatorId,
            status: 'simple_review',
        );
        $this->addEventsOnce($adjacent, [
            $this->event((int) $centerC->id, $conflictDay, '14:30', '15:00', 'تجريبي — موعد متتابع بلا تداخل'),
        ]);

        $approved = $this->newPlan(
            tag: "[MEDIA-CALENDAR-DEMO:{$monthTag}] حزمة معتمدة ومقفلة",
            month: $month,
            centers: [$centerB],
            project: $projectA,
            creatorId: $creatorId,
            status: 'simple_completed',
        );
        if ($approved->wasRecentlyCreated) {
            $approved->update([
                'locked_at' => now(),
                'locked_by' => $creatorId,
                'approved_at' => now(),
            ]);
        }
        $this->addEventsOnce($approved, [
            $this->event((int) $centerB->id, $approvedDay, '16:00', '17:00', 'تجريبي — فعالية في حزمة معتمدة'),
        ]);

        $this->command?->info('تمت إضافة بيانات تجربة التقويم الإعلامي لشهر '.$monthTag.' (دون تعديل أو حذف الخطط الموجودة).');
    }

    private function newPlan(string $tag, Carbon $month, array $centers, Project $project, ?int $creatorId, string $status): MediaPlan
    {
        $plan = MediaPlan::firstOrCreate(
            ['note' => $tag],
            [
                'month_date' => $month->toDateString(),
                'center_id' => $centers[0]->id,
                'project_id' => $project->id,
                'created_by' => $creatorId,
                'workflow_version' => 'simple',
                'status' => $status,
                'locked_at' => $status === 'simple_completed' ? now() : null,
                'locked_by' => $status === 'simple_completed' ? $creatorId : null,
                'approved_at' => $status === 'simple_completed' ? now() : null,
            ],
        );

        if ($plan->wasRecentlyCreated) {
            $plan->centers()->sync(collect($centers)->pluck('id')->all());
            $plan->logWorkflow('demo_seeded', null, 'بيانات تجريبية لإنشاء التقويم الإعلامي', $status);
        }

        return $plan;
    }

    private function addEventsOnce(MediaPlan $plan, array $events): void
    {
        if (! $plan->wasRecentlyCreated || $plan->events()->exists()) {
            return;
        }

        foreach ($events as $event) {
            $plan->events()->create($event);
        }
    }

    private function event(int $centerId, string $date, string $start, string $end, string $name): array
    {
        return [
            'center_id' => $centerId,
            'event_date' => $date,
            'event_time' => $start,
            'event_end_time' => $end,
            'day' => Carbon::parse($date)->locale('ar')->translatedFormat('l'),
            'event_name' => $name,
            'location' => 'موقع تجريبي',
            'coverage_type' => 'تصوير وتوثيق',
            'notes' => 'سجل تجريبي أُنشئ بواسطة MediaPlanDemoSeeder',
        ];
    }

    private function freeDate(Carbon $month, int $centerId, array $exclude = []): string
    {
        for ($day = 1; $day <= min($month->daysInMonth, 28); $day++) {
            $date = $month->copy()->day($day)->toDateString();
            if (in_array($date, $exclude, true)) {
                continue;
            }

            $hasPlanEvent = MediaPlanEvent::query()
                ->whereDate('event_date', $date)
                ->where(function ($query) use ($centerId) {
                    $query->where('center_id', $centerId)
                        ->orWhere(function ($legacy) use ($centerId) {
                            $legacy->whereNull('center_id')
                                ->whereHas('plan', fn ($plan) => $plan->where('center_id', $centerId));
                        });
                })
                ->exists();

            if (! $hasPlanEvent) {
                return $date;
            }
        }

        throw new RuntimeException('لم يُعثر على يوم خالٍ في الشهر الحالي للمركز رقم '.$centerId.'. لم تُنشأ أي بيانات.');
    }
}
