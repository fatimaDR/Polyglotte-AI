<?php

namespace App\Service\AI;

interface LLMClientInterface
{
    public function chat(array $messages): array;
}