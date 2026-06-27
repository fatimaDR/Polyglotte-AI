<?php

namespace App\Service;

use App\Entity\TutorMemory;
use App\Repository\TutorMemoryRepository;
use Doctrine\ORM\EntityManagerInterface;

final class TutorMemoryService
{
    public function __construct(
        private readonly TutorMemoryRepository  $tutorMemoryRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return array{userId: string, level: string, errors: array<int, string>, history: list<array<string, mixed>>}
     */
    public function load(string $userId): array
    {
        $memory = $this->tutorMemoryRepository->findOneByUserId($userId);
       
        if ($memory === null) {
            return [
                'userId'  => $userId,
                'level'   => 'A1',
                'errors'  => [],
                'history' => [],
            ];
        }

        return [
            'userId'  => $memory->getUserId(),  // string (non-nullable après FIX BUG 2)
            'level'   => $memory->getLevel(),
            'errors'  => $memory->getErrors(),
            'history' => $memory->getHistory(),
        ];
    }

    /**
     * Persiste ou met à jour une interaction.
     *
     * FIX BUG 4 : wrap Doctrine dans un try/catch explicite.
     * Avant : toute exception remontait dans TutorController qui renvoyait
     * HTTP 400 sans indiquer que c'était une erreur de persistance.
     * Maintenant : l'erreur est identifiable et loggable séparément.
     *
     * @param  array<int, string> $detectedErrors
     * @return array{userId: string, level: string, errors: array<int, string>, history: list<array<string, mixed>>}
     */
    public function storeInteraction(
        string $userId,
        string $input,
        string $level,
        array  $detectedErrors,
    ): array {

        $memoryEntity = $this->tutorMemoryRepository->findOneByUserId($userId);

        $isNew = $memoryEntity === null;
        if ($isNew) {
            $memoryEntity = new TutorMemory();
            $memoryEntity->setUserId($userId);
        }

        // ── Erreurs : merge + dédoublonnage + cap 50 ──────────────
        $merged = array_values(array_unique(array_merge(
            $memoryEntity->getErrors(),
            $detectedErrors,
        )));
        $merged = array_slice($merged, 0, 50);

        // ── Historique : ajout + cap 20 entrées ───────────────────
        $history   = $memoryEntity->getHistory();
        $history[] = [
            'at'    => (new \DateTimeImmutable())->format(\DateTimeInterface::ATOM),
            'input' => mb_substr($input, 0, 500),
        ];
        $history = array_slice($history, -20);

        $memoryEntity
            ->setLevel($level)
            ->setErrors($merged)
            ->setHistory($history);
        // Note : setUpdatedAt() inutile ici car touchUpdatedAt()
        // est déclenché par PrePersist/PreUpdate (lifecycle callback)

        try {
            if ($isNew) {
                // persist() uniquement pour les nouvelles entités
                // Les entités déjà chargées par Doctrine sont auto-trackées
                $this->entityManager->persist($memoryEntity);
            }

            $this->entityManager->flush();
            // dd([
            //     'id' => $memoryEntity->getId(),
            //     'userId' => $memoryEntity->getUserId(),
            // ]);


        } catch (\Throwable $e) {
            throw new \RuntimeException(
                sprintf(
                    'Échec de persistance TutorMemory (userId=%s) : %s',
                    $userId,
                    $e->getMessage(),
                ),
                0,
                $e,
            );
        }

        return [
            'userId'  => $memoryEntity->getUserId(),
            'level'   => $memoryEntity->getLevel(),
            'errors'  => $memoryEntity->getErrors(),
            'history' => $memoryEntity->getHistory(),
        ];
    }
}