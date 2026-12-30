<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The 14 regulated UK food allergens (Food Information Regulations 2014 / Natasha's Law).
 */
enum UkAllergen: string
{
    case Celery = 'celery';
    case CerealsGluten = 'cereals_containing_gluten';
    case Crustaceans = 'crustaceans';
    case Eggs = 'eggs';
    case Fish = 'fish';
    case Lupin = 'lupin';
    case Milk = 'milk';
    case Molluscs = 'molluscs';
    case Mustard = 'mustard';
    case Peanuts = 'peanuts';
    case Sesame = 'sesame';
    case Soybeans = 'soybeans';
    case Sulphites = 'sulphur_dioxide_and_sulphites';
    case TreeNuts = 'tree_nuts';

    public function label(): string
    {
        return match ($this) {
            self::Celery => 'Celery',
            self::CerealsGluten => 'Cereals containing gluten',
            self::Crustaceans => 'Crustaceans',
            self::Eggs => 'Eggs',
            self::Fish => 'Fish',
            self::Lupin => 'Lupin',
            self::Milk => 'Milk',
            self::Molluscs => 'Molluscs',
            self::Mustard => 'Mustard',
            self::Peanuts => 'Peanuts',
            self::Sesame => 'Sesame',
            self::Soybeans => 'Soybeans',
            self::Sulphites => 'Sulphur dioxide and sulphites',
            self::TreeNuts => 'Tree nuts',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
