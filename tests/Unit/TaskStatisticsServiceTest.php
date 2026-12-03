<?php

namespace Tests\Unit;

use App\Models\Task;
use App\Services\TaskStatisticsService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TaskStatisticsServiceTest extends TestCase
{
    private TaskStatisticsService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new TaskStatisticsService();
    }

    public function test_calculate_summary_returns_zeroes_for_empty_tasks(): void
    {
        $summary = $this->service->calculateSummary([]);

        $this->assertSame([
            'total' => 0,
            'pending' => 0,
            'in_progress' => 0,
            'completed' => 0,
            'completion_rate' => 0.0,
        ], $summary);
    }

    public function test_calculate_summary_counts_statuses_and_completion_rate(): void
    {
        $tasks = [
            ['status' => Task::STATUS_PENDING],
            ['status' => Task::STATUS_IN_PROGRESS],
            ['status' => Task::STATUS_COMPLETED],
            ['status' => Task::STATUS_COMPLETED],
        ];

        $summary = $this->service->calculateSummary($tasks);

        $this->assertSame(4, $summary['total']);
        $this->assertSame(50.0, $summary['completion_rate']);
    }

    public function test_is_overdue_detects_past_due_incomplete_task(): void
    {
        $reference = Carbon::parse('2026-12-03');

        $this->assertTrue($this->service->isOverdue('2026-12-01', Task::STATUS_PENDING, $reference));
        $this->assertFalse($this->service->isOverdue('2026-12-01', Task::STATUS_COMPLETED, $reference));
        $this->assertFalse($this->service->isOverdue('2026-12-05', Task::STATUS_PENDING, $reference));
    }
}