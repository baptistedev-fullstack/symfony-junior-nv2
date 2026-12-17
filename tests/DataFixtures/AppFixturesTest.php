<?php

namespace App\Tests\DataFixtures;

use App\DataFixtures\AppFixtures;
use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class AppFixturesTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);
        static::getContainer()->get(AppFixtures::class)->load($this->entityManager);
        $this->entityManager->clear();
    }

    public function testFixturesLoad(): void
    {
        $tasks = $this->entityManager->getRepository(Task::class)->findAll();

        $this->assertCount(12, $tasks);
        $this->assertCount(4, array_filter($tasks, static fn (Task $task) => $task->isDone()));

        $titles = array_map(static fn (Task $task) => $task->getTitle(), $tasks);
        $this->assertContains('Épinards', $titles);
        $this->assertContains('Œufs', $titles);
    }
}
