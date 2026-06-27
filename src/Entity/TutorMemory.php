<?php

namespace App\Entity;

use App\Repository\TutorMemoryRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TutorMemoryRepository::class)]
#[ORM\Table(name: 'tutor_memory')]
#[ORM\UniqueConstraint(name: 'uniq_tutor_memory_user_id', fields: ['userId'])]
#[ORM\HasLifecycleCallbacks]
class TutorMemory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * FIX BUG 2 : était ?string (nullable) → string (non-nullable).
     * La colonne SQL est NOT NULL — le type PHP doit être cohérent.
     * Un userId null causerait une violation de contrainte au flush()
     * rattrapée silencieusement par TutorController → rien en base.
     */
    #[ORM\Column(length: 190, nullable: false)]
    private string $userId = '';

    #[ORM\Column(length: 10, nullable: false, options: ['default' => 'A1'])]
    private string $level = 'A1';

    /** @var array<int, string> */
    #[ORM\Column(type: 'json', nullable: false)]
    private array $errors = [];

    /** @var array<int, array<string, mixed>> */
    #[ORM\Column(type: 'json', nullable: false)]
    private array $history = [];

    /**
     * FIX BUG 3 : était #[ORM\Column] sans nullable:true.
     * Doctrine mappe ça en NOT NULL, mais la propriété commence à null.
     * Si PrePersist ne se déclenche pas (BUG 1) → INSERT échoue sur
     * la contrainte NOT NULL → exception silencieuse → rien en base.
     * Correction : nullable: true car c'est réellement nullable au départ.
     */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    // ─── Getters / Setters ────────────────────────────────────────

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * FIX BUG 2 : retourne string (non-nullable) au lieu de ?string.
     * TutorMemoryService::load() utilise getUserId() comme clé de tableau
     * — un null provoquerait une erreur de type PHP 8 en strict mode.
     */
    public function getUserId(): string
    {
        return $this->userId;
    }

    public function setUserId(string $userId): static
    {
        $userId = trim($userId);
        if ($userId === '') {
            throw new \InvalidArgumentException('TutorMemory userId cannot be empty.');
        }

        $this->userId = $userId;

        return $this;
    }

    public function getLevel(): string
    {
        return $this->level;
    }

    public function setLevel(string $level): static
    {
        $level = strtoupper(trim($level));
        if (!in_array($level, ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'], true)) {
            $level = 'A1';
        }

        $this->level = $level;

        return $this;
    }

    /** @return array<int, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /** @param array<int, string> $errors */
    public function setErrors(array $errors): static
    {
        $this->errors = array_values($errors);

        return $this;
    }

    /** @return array<int, array<string, mixed>> */
    public function getHistory(): array
    {
        return $this->history;
    }

    /** @param array<int, array<string, mixed>> $history */
    public function setHistory(array $history): static
    {
        $this->history = array_values($history);

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function touchUpdatedAt(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}