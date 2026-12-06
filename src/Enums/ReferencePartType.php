<?php

declare(strict_types=1);

namespace AIArmada\References\Enums;

enum ReferencePartType: string
{
    case Volume = 'volume';
    case Juz = 'juz';
    case Surah = 'surah';
    case Chapter = 'chapter';
    case Section = 'section';
    case Page = 'page';

    public function label(): string
    {
        return match ($this) {
            self::Volume => 'Volume',
            self::Juz => 'Juz',
            self::Surah => 'Surah',
            self::Chapter => 'Chapter',
            self::Section => 'Section',
            self::Page => 'Page',
        };
    }
}
