<?php

namespace App\Task;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * La saisie des formulaires d'ajout et de modification. L'entité n'est changée qu'une fois la saisie valide.
 */
class TaskData
{
    // Les espaces autour du titre, même invisibles, sont déjà retirés par le formulaire (option « trim »).
    // Un seul message à la fois, le premier qui échoue.
    #[Assert\Sequentially([
        new Assert\NotBlank(message: 'Écrivez une tâche.'),
        new Assert\Length(max: 120, maxMessage: 'La tâche ne doit pas dépasser 120 caractères.'),
    ])]
    public ?string $title = null;
}
