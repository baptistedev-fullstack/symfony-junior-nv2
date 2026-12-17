<?php

namespace App\Task;

/**
 * L'ordre de la liste ; la valeur sert dans l'adresse de la page.
 */
enum TaskSort: string
{
    case Recent = 'recentes';
    case Title = 'titre';

    public function label(): string
    {
        return match ($this) {
            self::Recent => 'Les plus récentes',
            self::Title => 'Par titre',
        };
    }
}
