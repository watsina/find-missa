<?php

namespace Database\Seeders;

use App\Models\Holiday;
use App\Enums\HolidayType;
use Illuminate\Database\Seeder;

/**
 * The feasts that every country shares. Each country can customise them, for
 * example where Epiphany is on a Sunday.
 */
class HolidaySeeder extends Seeder
{
    /**
     * By slug, in the order of the year.
     */
    protected const array HOLIDAYS = [
        'mary-mother-of-god' => ['name' => 'Solemnity of Mary, Mother of God', 'type' => HolidayType::Fixed, 'fixed_month' => 1, 'fixed_day' => 1, 'liturgical_color' => 'white', 'is_holy_day_of_obligation' => true],
        'epiphany' => ['name' => 'Epiphany', 'type' => HolidayType::Fixed, 'fixed_month' => 1, 'fixed_day' => 6, 'liturgical_color' => 'white'],
        'presentation-of-the-lord' => ['name' => 'Presentation of the Lord (Candlemas)', 'type' => HolidayType::Fixed, 'fixed_month' => 2, 'fixed_day' => 2, 'liturgical_color' => 'white'],
        'saint-joseph' => ['name' => 'Saint Joseph, Spouse of the Blessed Virgin Mary', 'type' => HolidayType::Fixed, 'fixed_month' => 3, 'fixed_day' => 19, 'liturgical_color' => 'white'],
        'annunciation' => ['name' => 'Annunciation of the Lord', 'type' => HolidayType::Fixed, 'fixed_month' => 3, 'fixed_day' => 25, 'liturgical_color' => 'white'],
        'nativity-of-john-the-baptist' => ['name' => 'Nativity of Saint John the Baptist', 'type' => HolidayType::Fixed, 'fixed_month' => 6, 'fixed_day' => 24, 'liturgical_color' => 'white'],
        'saints-peter-and-paul' => ['name' => 'Saints Peter and Paul', 'type' => HolidayType::Fixed, 'fixed_month' => 6, 'fixed_day' => 29, 'liturgical_color' => 'red'],
        'transfiguration' => ['name' => 'Transfiguration of the Lord', 'type' => HolidayType::Fixed, 'fixed_month' => 8, 'fixed_day' => 6, 'liturgical_color' => 'white'],
        'assumption' => ['name' => 'Assumption of the Blessed Virgin Mary', 'type' => HolidayType::Fixed, 'fixed_month' => 8, 'fixed_day' => 15, 'liturgical_color' => 'white', 'is_holy_day_of_obligation' => true],
        'nativity-of-mary' => ['name' => 'Nativity of the Blessed Virgin Mary', 'type' => HolidayType::Fixed, 'fixed_month' => 9, 'fixed_day' => 8, 'liturgical_color' => 'white'],
        'exaltation-of-the-holy-cross' => ['name' => 'Exaltation of the Holy Cross', 'type' => HolidayType::Fixed, 'fixed_month' => 9, 'fixed_day' => 14, 'liturgical_color' => 'red'],
        'all-saints' => ['name' => 'All Saints Day', 'type' => HolidayType::Fixed, 'fixed_month' => 11, 'fixed_day' => 1, 'liturgical_color' => 'white', 'is_holy_day_of_obligation' => true],
        'all-souls' => ['name' => 'All Souls Day', 'type' => HolidayType::Fixed, 'fixed_month' => 11, 'fixed_day' => 2, 'liturgical_color' => 'purple'],
        'immaculate-conception' => ['name' => 'Immaculate Conception', 'type' => HolidayType::Fixed, 'fixed_month' => 12, 'fixed_day' => 8, 'liturgical_color' => 'white', 'is_holy_day_of_obligation' => true],
        'christmas-eve' => ['name' => 'Christmas Eve', 'type' => HolidayType::Fixed, 'fixed_month' => 12, 'fixed_day' => 24, 'liturgical_color' => 'purple'],
        'christmas' => ['name' => 'Christmas', 'type' => HolidayType::Fixed, 'fixed_month' => 12, 'fixed_day' => 25, 'liturgical_color' => 'white', 'is_holy_day_of_obligation' => true],
        'saint-stephen' => ['name' => 'Saint Stephen, First Martyr', 'type' => HolidayType::Fixed, 'fixed_month' => 12, 'fixed_day' => 26, 'liturgical_color' => 'red'],
        'saint-john-apostle' => ['name' => 'Saint John, Apostle and Evangelist', 'type' => HolidayType::Fixed, 'fixed_month' => 12, 'fixed_day' => 27, 'liturgical_color' => 'white'],
        'holy-innocents' => ['name' => 'Holy Innocents', 'type' => HolidayType::Fixed, 'fixed_month' => 12, 'fixed_day' => 28, 'liturgical_color' => 'red'],
        'holy-family' => ['name' => 'Holy Family', 'type' => HolidayType::Computed, 'computation_rule' => ['special' => 'sunday_in_octave_of_christmas'], 'liturgical_color' => 'white'],

        'ash-wednesday' => ['name' => 'Ash Wednesday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => -46, 'liturgical_color' => 'purple'],
        'first-sunday-of-lent' => ['name' => 'First Sunday of Lent', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => -42, 'liturgical_color' => 'purple'],
        'palm-sunday' => ['name' => 'Palm Sunday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => -7, 'liturgical_color' => 'red'],
        'holy-thursday' => ['name' => 'Holy Thursday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => -3, 'liturgical_color' => 'white', 'suppresses_regular_schedule' => true],
        'good-friday' => ['name' => 'Good Friday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => -2, 'liturgical_color' => 'red', 'suppresses_regular_schedule' => true],
        'holy-saturday' => ['name' => 'Holy Saturday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => -1, 'liturgical_color' => 'white', 'suppresses_regular_schedule' => true],
        'easter-sunday' => ['name' => 'Easter Sunday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 0, 'liturgical_color' => 'white', 'is_holy_day_of_obligation' => true],
        'easter-monday' => ['name' => 'Easter Monday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 1, 'liturgical_color' => 'white'],
        'divine-mercy-sunday' => ['name' => 'Divine Mercy Sunday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 7, 'liturgical_color' => 'white'],
        'ascension' => ['name' => 'Ascension of the Lord', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 39, 'liturgical_color' => 'white', 'is_holy_day_of_obligation' => true],
        'pentecost' => ['name' => 'Pentecost Sunday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 49, 'liturgical_color' => 'red', 'is_holy_day_of_obligation' => true],
        'trinity-sunday' => ['name' => 'Trinity Sunday', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 56, 'liturgical_color' => 'white'],
        'corpus-christi' => ['name' => 'Corpus Christi', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 60, 'liturgical_color' => 'white'],
        'sacred-heart' => ['name' => 'Sacred Heart of Jesus', 'type' => HolidayType::EasterRelative, 'easter_offset_days' => 68, 'liturgical_color' => 'white'],
    ];

    /**
     * Add the ones that are missing. Holidays that exist are left alone, so
     * that the changes of super admins survive. Correct those in a migration.
     */
    public function run(): void
    {
        foreach (self::HOLIDAYS as $slug => $holiday) {
            Holiday::firstOrCreate(['slug' => $slug, 'team_id' => null], $holiday);
        }
    }
}
