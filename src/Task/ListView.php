<?php

namespace App\Task;

use App\Entity\Task;

/**
 * Ce que la page montre : les tâches, le compteur, et le filtre et le tri choisis.
 */
final readonly class ListView
{
    /**
     * @param list<Task> $tasks
     */
    public function __construct(
        public array $tasks,
        public int $todoCount,
        public TaskFilter $filter,
        public TaskSort $sort,
    ) {
    }

    /**
     * Les paramètres d'adresse qui mènent à cette même vue.
     *
     * @return array{etat: string, tri: string}
     */
    public function query(): array
    {
        return ['etat' => $this->filter->value, 'tri' => $this->sort->value];
    }
}
