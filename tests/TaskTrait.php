<?php

namespace App\Tests;

use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\DatePoint;

/**
 * Crée des tâches enregistrées en base ; à utiliser dans un KernelTestCase démarré.
 */
trait TaskTrait
{
    private function createTask(string $title = 'Acheter du pain', bool $done = false, string $createdAt = '2026-12-17 10:00'): Task
    {
        $task = new Task($title, new DatePoint($createdAt.' UTC'));
        $task->markAs($done);

        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($task);
        $entityManager->flush();

        return $task;
    }

    /**
     * Relit la base : sans clear(), Doctrine rendrait l'objet déjà en mémoire.
     */
    private function findTask(int $id): ?Task
    {
        $entityManager = static::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        return $entityManager->find(Task::class, $id);
    }
}
