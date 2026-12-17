<?php

namespace App\Task;

/**
 * Les tâches à afficher ; la valeur sert dans l'adresse de la page.
 */
enum TaskFilter: string
{
    case All = 'toutes';
    case Todo = 'a-faire';
    case Done = 'terminees';

    public function label(): string
    {
        return match ($this) {
            self::All => 'Toutes',
            self::Todo => 'À faire',
            self::Done => 'Terminées',
        };
    }
}
