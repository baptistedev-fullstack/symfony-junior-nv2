<?php

namespace App\Repository;

use App\Entity\Task;
use App\Task\TaskFilter;
use App\Task\TaskSort;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    /**
     * Le tri se termine toujours par l'id : deux tâches égales gardent le même ordre d'un affichage à l'autre.
     *
     * @return list<Task>
     */
    public function findList(TaskFilter $filter, TaskSort $sort): array
    {
        $queryBuilder = $this->createQueryBuilder('t');

        match ($filter) {
            TaskFilter::All => null,
            TaskFilter::Todo => $queryBuilder->andWhere('t.done = false'),
            TaskFilter::Done => $queryBuilder->andWhere('t.done = true'),
        };

        match ($sort) {
            TaskSort::Recent => $queryBuilder->orderBy('t.createdAt', 'DESC')->addOrderBy('t.id', 'DESC'),
            TaskSort::Title => $queryBuilder->orderBy('t.title', 'ASC')->addOrderBy('t.id', 'ASC'),
        };

        return $queryBuilder->getQuery()->getResult();
    }

    public function countTodo(): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.done = false')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
