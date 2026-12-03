<?php

namespace App\Services;

use App\Models\Task;
use Carbon\Carbon;

class TaskStatisticsService
{
    public function calculateSummary(array $tasks): array
    {
        $total = count($tasks);
        $pending = 0;
        $inProgress = 0;
        $completed = 0;

        foreach ($tasks as $task) {
            $status = $task['status'] ?? Task::STATUS_PENDING;
            match ($status) {
                Task::STATUS_COMPLETED => $completed++,
                Task::STATUS_IN_PROGRESS => $inProgress++,
                default => $pending++,
            };
        }

        $completionRate = $total > 0 ? round(($completed / $total) * 100, 2) : 0.0;

        return [
            'total' => $total,
            'pending' => $pending,
            'in_progress' => $inProgress,
            'completed' => $completed,
            'completion_rate' => $completionRate,
        ];
    }

    public function isOverdue(?string $dueDate, string $status, ?Carbon $referenceDate = null): bool
    {
        if ($dueDate === null || $status === Task::STATUS_COMPLETED) {
            return false;
        }

        $today = ($referenceDate ?? Carbon::today())->startOfDay();
        $due = Carbon::parse($dueDate)->startOfDay();

        return $due->lt($today);
    }
}