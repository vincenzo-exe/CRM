<?php

namespace App\Enum;

enum InteractionType: string
{
    case CALL = 'Appel';
    case EMAIL = 'E-mail';
    case MEETING = 'Réunion';
}
