<?php

namespace App\Enums;

/**
 * Où en est l'envoi d'une demande au CRM.
 *
 * Une demande naît « en_cours » : le site l'enregistre ici avant de l'envoyer
 * au CRM. Si elle y reste, le site est tombé entre les deux — elle est à vérifier.
 */
enum StatutCrm: string
{
    case EnCours = 'en_cours';
    case Transmis = 'transmis';
    case Refuse = 'refuse';
}
