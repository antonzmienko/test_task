<?php

namespace App\Services\User;

use App\Entity\User;
use App\Repository\UserRepository;
use Symfony\Component\HttpFoundation\Response;

readonly class GetUserService
{
    public function __construct(
        private UserRepository $userRepository,
    ) {
    }

    /**
     * @throws NotFoundUserException
     */
    public function __invoke(int $userId): User
    {
        if (!$user = $this->getUser($userId)) {
            throw new NotFoundUserException(sprintf('User %s not found.', $userId), Response::HTTP_BAD_REQUEST);
        }

        return $user;
    }

    private function getUser(int $userId): User|false
    {
        /** @var User|null $user */
        $user = $this->userRepository->find($userId);

        return $user ?? false;
    }
}
