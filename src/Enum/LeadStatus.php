<?php

namespace App\Enum;

enum LeadStatus: string
{
    case NEW = 'Nouveau';
    case IN_PROGRESS = 'En cours';
    case CONVERTED = 'Converti';
    case LOST = 'Perdu';
}
