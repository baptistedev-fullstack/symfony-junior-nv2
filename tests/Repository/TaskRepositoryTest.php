<?php

namespace App\Tests\Repository;

use App\Repository\TaskRepository;
use App\Task\TaskFilter;
use App\Task\TaskSort;
use App\Tests\TaskTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class TaskRepositoryTest extends KernelTestCase
{
    use TaskTrait;

    private TaskRepository $repository;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->repository = static::getContainer()->get(TaskRepository::class);
    }

    /**
     * @param list<string> $titles
     */
    #[DataProvider('filters')]
    public function testFilter(TaskFilter $filter, array $titles): void
    {
        $this->createTask('Ranger', done: false);
        $this->createTask('Laver', done: true);
        $this->createTask('Cuisiner', done: false);
        $this->createTask('Arroser', done: true);

        $found = array_map(static fn ($task) => $task->getTitle(), $this->repository->findList($filter, TaskSort::Title));

        $this->assertSame($titles, $found);
    }

    /**
     * @return iterable<string, array{TaskFilter, list<string>}>
     */
    public static function filters(): iterable
    {
        yield 'toutes' => [TaskFilter::All, ['Arroser', 'Cuisiner', 'Laver', 'Ranger']];
        yield 'à faire' => [TaskFilter::Todo, ['Cuisiner', 'Ranger']];
        yield 'terminées' => [TaskFilter::Done, ['Arroser', 'Laver']];
    }

    public function testRecentSortUsesTheIdForEqualDates(): void
    {
        $oldest = $this->createTask('Plus ancienne', createdAt: '2026-12-16 08:00');
        $first = $this->createTask('Première', createdAt: '2026-12-17 10:00');
        $second = $this->createTask('Seconde', createdAt: '2026-12-17 10:00');
        $newest = $this->createTask('Plus récente', createdAt: '2026-12-18 08:00');

        $ids = array_map(static fn ($task) => $task->getId(), $this->repository->findList(TaskFilter::All, TaskSort::Recent));

        $this->assertSame([$newest->getId(), $second->getId(), $first->getId(), $oldest->getId()], $ids);
    }

    public function testTitleSortFollowsFrenchOrder(): void
    {
        foreach (['zèbre', 'Œufs', 'pain', 'Épinards', 'eau', 'Beurre'] as $title) {
            $this->createTask($title);
        }

        $titles = array_map(static fn ($task) => $task->getTitle(), $this->repository->findList(TaskFilter::All, TaskSort::Title));

        $this->assertSame(['Beurre', 'eau', 'Épinards', 'Œufs', 'pain', 'zèbre'], $titles);
    }

    public function testTitleSortUsesTheIdForEqualTitles(): void
    {
        $first = $this->createTask('Pain');
        $second = $this->createTask('Pain');

        $ids = array_map(static fn ($task) => $task->getId(), $this->repository->findList(TaskFilter::All, TaskSort::Title));

        $this->assertSame([$first->getId(), $second->getId()], $ids);
    }

    public function testCountTodoIgnoresDoneTasks(): void
    {
        $this->assertSame(0, $this->repository->countTodo());

        $this->createTask('Ranger');
        $this->createTask('Laver', done: true);
        $this->createTask('Cuisiner');

        $this->assertSame(2, $this->repository->countTodo());
    }
}
