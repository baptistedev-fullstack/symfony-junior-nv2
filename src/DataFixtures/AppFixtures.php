<?php

namespace App\DataFixtures;

use App\Entity\Task;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\Clock\DatePoint;

class AppFixtures extends Fixture
{
    /**
     * Titre => terminée ou non. Aucun hasard : deux chargements donnent les mêmes données.
     * Les accents et la ligature servent à vérifier le tri par titre.
     */
    private const TASKS = [
        'Acheter du pain' => false,
        'Arroser les plantes' => true,
        'Épinards' => false,
        'Œufs' => false,
        'Appeler le dentiste' => true,
        'Ranger le bureau' => false,
        'Réserver le train' => false,
        'Envoyer la facture' => true,
        'Préparer la réunion' => false,
        'Lire un chapitre' => false,
        'Sortir les poubelles' => true,
        'Planifier les vacances' => false,
    ];

    public function load(ObjectManager $manager): void
    {
        $createdAt = new DatePoint('2026-12-01 08:00 UTC');

        $rank = 0;
        foreach (self::TASKS as $title => $done) {
            $task = new Task($title, $createdAt->modify(sprintf('+%d hours', $rank * 6)));
            $task->markAs($done);
            $manager->persist($task);
            ++$rank;
        }

        $manager->flush();
    }
}
