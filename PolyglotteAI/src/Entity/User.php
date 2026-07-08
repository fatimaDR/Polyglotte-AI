<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    private string $username;

    #[ORM\Column(length: 10, options: ['default' => 'B1'])]
    private string $level = 'B1';

    #[ORM\Column(length: 5, options: ['default' => 'fr'])]
    private string $targetLanguage = 'fr';

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\OneToMany(
        targetEntity: ConversationMemory::class,
        mappedBy: 'user',
        cascade: ['remove']
    )]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $memories;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->memories  = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;
        return $this;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function setLevel(string $level): static
    {
        $this->level = $level;
        return $this;
    }

    public function getTargetLanguage(): string
    {
        return $this->targetLanguage;
    }

    public function setTargetLanguage(string $targetLanguage): static
    {
        $this->targetLanguage = $targetLanguage;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getMemories(): Collection
    {
        return $this->memories;
    }
}
