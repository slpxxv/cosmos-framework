<?php

declare(strict_types=1);

namespace Tests\Unit\Framework;

use Cosmos\Framework\Module\ModuleException;
use Cosmos\Framework\Module\ModuleRegistry;
use Cosmos\Framework\Module\ModuleState;
use Cosmos\Framework\Schedule\ModuleSchedule;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

final class ModuleScheduleTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir().'/cosmos-cron-'.bin2hex(random_bytes(4));
        mkdir($this->dir.'/Acme/Cron/etc', 0755, true);
        file_put_contents($this->dir.'/Acme/Cron/module.json', '{"name": "Acme_Cron"}');
    }

    protected function tearDown(): void
    {
        array_map('unlink', [$this->dir.'/Acme/Cron/module.json', $this->dir.'/Acme/Cron/etc/schedule.php']);
        array_map('rmdir', [$this->dir.'/Acme/Cron/etc', $this->dir.'/Acme/Cron', $this->dir.'/Acme', $this->dir]);
        parent::tearDown();
    }

    public function test_tasks_are_scheduled_and_a_project_can_override_them(): void
    {
        config(['cosmos.schedule' => ['Acme_Cron::weekly' => '0 6 * * *', 'Acme_Cron::off' => false]]);

        $events = $this->events("[
            'Acme_Cron::often' => ['command' => 'inspire', 'cron' => '*/5 * * * *'],
            'Acme_Cron::weekly' => ['job' => stdClass::class, 'cron' => '0 8 * * 1'],
            'Acme_Cron::off' => ['command' => 'inspire', 'cron' => '* * * * *'],
        ]");

        $this->assertSame(['*/5 * * * *', '0 6 * * *'], array_map(fn (Event $e) => $e->expression, $events));
        $this->assertTrue($events[0]->withoutOverlapping);
    }

    public function test_an_incomplete_task_names_the_module(): void
    {
        $this->expectException(ModuleException::class);
        $this->expectExceptionMessage('Acme_Cron');

        $this->events("['Acme_Cron::broken' => ['command' => 'inspire']]");
    }

    /** @return list<Event> */
    private function events(string $tasks): array
    {
        file_put_contents($this->dir.'/Acme/Cron/etc/schedule.php', "<?php return {$tasks};");
        $schedule = new Schedule;
        (new ModuleSchedule(new ModuleRegistry($this->dir, new ModuleState('/nonexistent'))))->register($schedule);

        return $schedule->events();
    }
}
