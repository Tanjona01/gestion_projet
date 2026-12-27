<?php

namespace App\Security;

use App\Entity\User;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class ClientEmailVerifiedUserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof User && $user->isClientRole() && !$user->isEmailVerified()) {
            throw new CustomUserMessageAuthenticationException('Confirmez votre adresse e-mail avant de vous connecter. Vous pouvez demander un nouveau lien ci-dessous.');
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
    }
}
