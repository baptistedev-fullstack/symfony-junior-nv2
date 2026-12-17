<?php

namespace App\Tests\Entity;

use App\Entity\Task;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\DatePoint;

class TaskTest extends TestCase
{
    public function testTaskStartsTodo(): void
    {
        $task = new Task('Acheter du pain', new DatePoint('2026-12-17 10:00 UTC'));

        $this->assertFalse($task->isDone());
        $this->assertSame('Acheter du pain', $task->getTitle());
        $this->assertNull($task->getId());
    }

    public function testMarkAsSetsTheStateWithoutToggling(): void
    {
        $task = new Task('Acheter du pain', new DatePoint('2026-12-17 10:00 UTC'));

        $task->markAs(true);
        $task->markAs(true);
        $this->assertTrue($task->isDone());

        $task->markAs(false);
        $task->markAs(false);
        $this->assertFalse($task->isDone());
    }

    public function testRenameChangesTheTitle(): void
    {
        $task = new Task('Acheter du pain', new DatePoint('2026-12-17 10:00 UTC'));

        $task->rename('Acheter du lait');

        $this->assertSame('Acheter du lait', $task->getTitle());
    }

    public function testCreationDateIsStoredInUtc(): void
    {
        $task = new Task('Acheter du pain', new DatePoint('2026-12-17 10:00 Europe/Paris'));

        $this->assertSame('2026-12-17T09:00:00+00:00', $task->getCreatedAt()->format(\DATE_ATOM));
    }
}
