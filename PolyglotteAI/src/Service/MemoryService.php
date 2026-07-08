<?php

namespace App\Service;

use App\Entity\ConversationMemory;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class MemoryService
{
    private const MAX_HISTORY = 20;

    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Persist one message (user or assistant) for a given user.
     */
    public function saveMessage(
        User   $user,
        string $role,
        string $content,
        string $mode
    ): void {
        $memory = new ConversationMemory($user, $role, $content, $mode);
        $this->em->persist($memory);
        $this->em->flush();
    }

    /**
     * Return the last $limit messages formatted for the Gemini chat API:
     * [['role' => 'user'|'assistant', 'content' => '...'], ...]
     */
    public function getHistory(User $user, int $limit = self::MAX_HISTORY): array
    {
        $repo = $this->em->getRepository(ConversationMemory::class);

        /** @var ConversationMemory[] $memories */
        $memories = $repo->findBy(
            ['user' => $user],
            ['createdAt' => 'DESC'],
            $limit
        );

        // Reverse so the oldest message comes first (chronological order)
        $memories = array_reverse($memories);

        return array_map(
            static fn(ConversationMemory $m) => [
                'role'    => $m->getRole(),
                'content' => $m->getContent(),
            ],
            $memories
        );
    }

    /**
     * Wipe the entire conversation history for a user.
     */
    public function clearHistory(User $user): void
    {
        $this->em
            ->createQuery('DELETE FROM App\Entity\ConversationMemory m WHERE m.user = :user')
            ->execute(['user' => $user]);
    }
}
