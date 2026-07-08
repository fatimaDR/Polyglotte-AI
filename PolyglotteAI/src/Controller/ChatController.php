<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\AIGatewayService;
use App\Service\MemoryService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/chat')]
class ChatController extends AbstractController
{
    // ── Pages ────────────────────────────────────────────────────────────────

    #[Route('', name: 'chat_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('chat/index.html.twig');
    }

    // ── API endpoints ────────────────────────────────────────────────────────

    #[Route('/message', name: 'chat_message', methods: ['POST'])]
    public function message(
        Request                $request,
        AIGatewayService       $ai,
        MemoryService          $memory,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true) ?? [];

        // Resolve or create the current user (guest session)
        $userId = $request->getSession()->get('user_id');
        $user   = $userId
            ? $em->getRepository(User::class)->find($userId)
            : null;

        if (!$user instanceof User) {
            $user = $this->createGuestUser($em, $request);
        }

        // Extract request fields
        $userMessage = trim($data['message'] ?? '');
        $language    = $data['language'] ?? $user->getTargetLanguage();
        $level       = $data['level']    ?? $user->getLevel();
        $mode        = $data['mode']     ?? 'conversation';

        if ($userMessage === '') {
            return $this->json(['error' => 'Message cannot be empty.'], Response::HTTP_BAD_REQUEST);
        }

        // Fetch stored history and call the AI
        $history = $memory->getHistory($user);
        $reply   = $ai->chat($userMessage, $history, $language, $level, $mode);

        // Persist both turns
        $memory->saveMessage($user, 'user',      $userMessage, $mode);
        $memory->saveMessage($user, 'assistant', $reply,       $mode);

        // Sync user preferences
        $user->setTargetLanguage($language)->setLevel($level);
        $em->flush();

        return $this->json(['reply' => $reply]);
    }

    #[Route('/clear', name: 'chat_clear', methods: ['POST'])]
    public function clear(
        Request                $request,
        MemoryService          $memory,
        EntityManagerInterface $em
    ): JsonResponse {
        $userId = $request->getSession()->get('user_id');
        $user   = $userId ? $em->getRepository(User::class)->find($userId) : null;

        if ($user instanceof User) {
            $memory->clearHistory($user);
        }

        return $this->json(['ok' => true]);
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    private function createGuestUser(EntityManagerInterface $em, Request $request): User
    {
        $user = (new User())->setUsername('guest_' . uniqid('', true));
        $em->persist($user);
        $em->flush();

        $request->getSession()->set('user_id', $user->getId());

        return $user;
    }
}
