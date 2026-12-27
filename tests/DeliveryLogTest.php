<?php

namespace BirchSeek\Statamic\Tests;

use BirchSeek\Statamic\Webhook\DeliveryLog;
use Illuminate\Support\Facades\File;

final class DeliveryLogTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/birchseek-'.uniqid();
        File::ensureDirectoryExists($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_finds_the_result_of_a_saved_delivery_only(): void
    {
        $log = new DeliveryLog($this->folder);
        $log->addSuccess('a', 'Title', ['id' => '1']);
        $log->addFailure('b', 'Title', 'No');

        $this->assertSame(['id' => '1'], $log->findResult('a'));
        $this->assertNull($log->findResult('b'));
        $this->assertNull($log->findResult(''));
        $this->assertSame('b', $log->latest()['id']);
    }

    public function test_keeps_the_last_100(): void
    {
        $log = new DeliveryLog($this->folder);

        foreach (range(1, 101) as $number) {
            $log->addSuccess("d$number", 'Title', ['id' => (string) $number]);
        }

        $this->assertNull($log->findResult('d1'));
        $this->assertSame(['id' => '2'], $log->findResult('d2'));
    }
}
