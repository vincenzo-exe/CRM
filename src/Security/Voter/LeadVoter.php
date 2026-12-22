<?php

namespace App\Security\Voter;

use App\Entity\Lead;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class LeadVoter extends Voter
{
    public const VIEW = 'LEAD_VIEW';
    public const EDIT = 'LEAD_EDIT';
    public const DELETE = 'LEAD_DELETE';
    public const INTERACT = 'LEAD_INTERACT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Lead
            && in_array($attribute, [self::VIEW, self::EDIT, self::DELETE, self::INTERACT], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User || !$subject instanceof Lead) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        return $subject->getOwner()?->getId() === $user->getId();
    }
}
