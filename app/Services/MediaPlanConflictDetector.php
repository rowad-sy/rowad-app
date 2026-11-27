<?php

namespace App\Services;

use Illuminate\Support\Collection;

class MediaPlanConflictDetector
{
    /**
     * Return event IDs that overlap another event in the same center and day.
     * Legacy events without an end time are shown as one-hour reservations.
     * This is informational only; it never blocks saving or approval.
     */
    public function conflictedEventIds(Collection $events): array
    {
        $conflicts = [];
        $groups = $events->groupBy(fn ($event) => ($event->center_id ?? $event->plan?->center_id ?? 'none')
            .'|'.$event->event_date->toDateString());

        foreach ($groups as $group) {
            $items = $group->sortBy(fn ($event) => substr((string) $event->event_time, 0, 8))->values();
            $active = [];

            foreach ($items as $event) {
                $start = substr((string) $event->event_time, 0, 8);
                $end = $event->event_end_time
                    ? substr((string) $event->event_end_time, 0, 8)
                    : date('H:i:s', strtotime($start) + 3600);

                $active = array_filter($active, fn ($entry) => $entry['end'] > $start);
                foreach ($active as $entry) {
                    $conflicts[(int) $event->id] = true;
                    $conflicts[$entry['id']] = true;
                }

                $active[] = ['id' => (int) $event->id, 'end' => $end];
            }
        }

        return $conflicts;
    }
}
