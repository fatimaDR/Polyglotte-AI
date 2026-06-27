<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserService
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function register(array $payload): User
    {
        $email = isset($payload['email']) ? mb_strtolower(trim((string) $payload['email'])) : '';
        $password = isset($payload['password']) ? (string) $payload['password'] : '';
        $fname = isset($payload['fname']) ? trim((string) $payload['fname']) : '';
        $lname = isset($payload['lname']) ? trim((string) $payload['lname']) : '';

        if ($email === '' || $password === '' || $fname === '' || $lname === '') {
            throw new \InvalidArgumentException('Les champs email, password, fname et lname sont obligatoires.');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Adresse email invalide.');
        }

        if (mb_strlen($password) < 8) {
            throw new \InvalidArgumentException('Le mot de passe doit contenir au moins 8 caracteres.');
        }

        if (!preg_match('/[^a-zA-Z0-9]/', $password)) {
            throw new \InvalidArgumentException('Le mot de passe doit contenir au moins un caractere special.');
        }

        if ($this->userRepository->findOneBy(['email' => $email]) !== null) {
            throw new \DomainException('Un compte existe deja avec cet email.');
        }

        $user = new User();
        $user->setEmail($email);
        $user->setFname($fname);
        $user->setLname($lname);
        $user->setCreatedAt(new \DateTimeImmutable());
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
