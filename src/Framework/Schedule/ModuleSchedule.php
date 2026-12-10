<?php

declare(strict_types=1);

namespace Cosmos\Framework\Schedule;

use Cosmos\Framework\Module\ModuleException;
use Cosmos\Framework\Module\ModuleRegistry;
use Illuminate\Console\Scheduling\Schedule;

final readonly class ModuleSchedule
{
    public function __construct(private ModuleRegistry $modules) {}

    public function register(Schedule $schedule): void
    {
        $overrides = (array) config('cosmos.schedule');

        foreach ($this->modules->collect('schedule.php') as $module => $tasks) {
            foreach ($tasks as $id => $task) {
                $cron = array_key_exists($id, $overrides) ? $overrides[$id] : ($task['cron'] ?? null);
                if ($cron === false) {
                    continue;
                }
                if (! is_string($cron) || isset($task['command']) === isset($task['job'])) {
                    throw new ModuleException(sprintf('%s: scheduled task "%s" needs "cron" and either "command" or "job".', $module, $id));
                }

                $event = isset($task['command']) ? $schedule->command($task['command']) : $schedule->job($task['job']);
                $event->name($id)->cron($cron)->withoutOverlapping();
            }
        }
    }
}
