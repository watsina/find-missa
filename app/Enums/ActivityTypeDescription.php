<?php

namespace App\Enums;

use Illuminate\Support\Str;

enum ActivityTypeDescription: string
{
    case Mass = 'mass';
    case Confession = 'confession';
    case Adoration = 'adoration';
    case AdorationChapel = 'adoration-chapel';
    case Benediction = 'benediction';
    case Exposition = 'exposition';
    case TraditionalLatinMass = 'traditional-latin-mass';
    case AnticipationMass = 'anticipation-mass';
    case MassOfTheLordsSupper = 'mass-of-the-lords-supper';
    case GoodFridayService = 'good-friday-service';
    case EasterVigilMass = 'easter-vigil-mass';
    case EasterMass = 'easter-mass';
    case EasterMondayMass = 'easter-monday-mass';
    case ChristmasVigilMass = 'christmas-vigil-mass';
    case ChristmasMass = 'christmas-mass';

    public function label(): string
    {
        return match ($this) {
            self::AdorationChapel => 'Adoration chapel',
            self::MassOfTheLordsSupper => "Mass of the Lord's Supper",
            default => Str::headline($this->value),
        };
    }

    public function type(): ActivityType
    {
        return match ($this) {
            self::Confession => ActivityType::Confession,
            self::Adoration, self::AdorationChapel, self::Benediction, self::Exposition => ActivityType::Adoration,
            default => ActivityType::Mass,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function getValidDescriptionsForType(string $type): array
    {
        return array_values(array_map(
            fn (self $description) => $description->value,
            array_filter(self::cases(), fn (self $description) => $description->type()->value === $type)
        ));
    }
}
