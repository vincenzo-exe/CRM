<?php

namespace App\Enum;

enum LeadSource: string
{
    case WEBSITE = 'Site web';
    case REFERRAL = 'Recommandation';
    case SOCIAL = 'Réseaux sociaux';
    case OTHER = 'Autre';
}
