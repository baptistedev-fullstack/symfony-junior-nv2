<?php

namespace App\Entity;

use App\Repository\TaskRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Clock\DatePoint;

#[ORM\Entity(repositoryClass: TaskRepository::class)]
class Task
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $done = false;

    #[ORM\Column]
    private DatePoint $createdAt;

    public function __construct(
        // Collation française : PostgreSQL trie « Épinards » et « Œufs » à leur place, pas après « zèbre ».
        #[ORM\Column(length: 120, options: ['collation' => 'fr-x-icu'])]
        private string $title,
        DatePoint $createdAt,
    ) {
        // Doctrine enregistre l'heure sans fuseau : on convertit une fois pour toutes en UTC.
        $this->createdAt = $createdAt->setTimezone(new \DateTimeZone('UTC'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function rename(string $title): void
    {
        $this->title = $title;
    }

    public function isDone(): bool
    {
        return $this->done;
    }

    /**
     * Fixe l'état au lieu de l'inverser : deux requêtes identiques, ou rejouées, donnent le même résultat.
     */
    public function markAs(bool $done): void
    {
        $this->done = $done;
    }

    public function getCreatedAt(): DatePoint
    {
        return $this->createdAt;
    }
}
