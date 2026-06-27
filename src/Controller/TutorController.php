<?php

namespace App\Controller;

use App\Service\TutorPipelineService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;

class TutorController extends AbstractController
{
    #[Route('/api/tutor/interact', name: 'api_tutor_interact', methods: ['POST'])]
    public function interact(Request $request, TutorPipelineService $pipelineService): JsonResponse
    {
        
        $payload = json_decode($request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['message' => 'Payload JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $authorizationHeader = $request->headers->get('Authorization') ?? $request->headers->get('X-Authorization') ?? $request->headers->get('X-Test-Auth');

        try {
            $result = $pipelineService->interact($payload, $authorizationHeader);
        } catch (HttpExceptionInterface $exception) {
            return $this->json(['message' => $exception->getMessage()], $exception->getStatusCode());
        } catch (\Throwable $exception) {
            return $this->json(['message' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }
        
        return $this->json($result);
    }

    
    // #[Route('/curl-test')]
    // public function curlTest(): JsonResponse
    // {
    //     return $this->json([
    //         'php_ini'      => php_ini_loaded_file(),
    //         'extensionDir' => ini_get('extension_dir'),
    //         'curlLoaded'   => extension_loaded('curl'),
    //         'curlExists'   => function_exists('curl_init'),
    //     ]);
    // }
}
