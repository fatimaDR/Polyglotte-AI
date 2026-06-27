<?php

namespace App\Controller;

use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RegisterController extends AbstractController
{
    #[Route('/api/register', name: 'api_register', methods: ['POST'])]
    public function __invoke(Request $request, UserService $userService): JsonResponse
    {
        // var_dump($request->getContent());
        $payload = json_decode($request->getContent(), true);

        if (!is_array($payload)) {
            return $this->json(
                ['message' => 'Payload JSON invalide.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        try {
            $user = $userService->register($payload);
        } catch (\InvalidArgumentException $exception) {
            return $this->json(
                ['message' => $exception->getMessage()],
                Response::HTTP_BAD_REQUEST
            );
        } catch (\DomainException $exception) {
            return $this->json(
                ['message' => $exception->getMessage()],
                Response::HTTP_CONFLICT
            );
        }

        return $this->json([
            'email' => $user->getEmail(),
            'fname' => $user->getFname(),
            'lname' => $user->getLname(),
            'createdAt' => $user->getCreatedAt()?->format(DATE_ATOM),
        ], Response::HTTP_CREATED);
    }
}
