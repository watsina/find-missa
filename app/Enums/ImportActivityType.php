<?php

namespace App\Enums;

enum ImportActivityType: string
{
    case Mass = 'Mass';
    case AnticipationMass = 'Anticipation Mass';
    case TraditionalLatinMass = 'Traditional Latin Mass';
    case Confession = 'Confession';
    case Adoration = 'Adoration';
    case Benediction = 'Benediction';
}
