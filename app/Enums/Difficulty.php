<?php

namespace App\Enums;

enum Difficulty: string
{
    case Mudah = 'mudah';
    case Sedang = 'sedang';
    case Sulit = 'sulit';

    /**
     * Label yang ditampilkan ke pengguna.
     */
    public function label(): string
    {
        return match ($this) {
            self::Mudah => 'Mudah',
            self::Sedang => 'Sedang',
            self::Sulit => 'Sulit',
        };
    }

    /**
     * Class Tailwind untuk badge tingkat kesulitan.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::Mudah => 'bg-pandan-soft text-pandan dark:bg-pandan/20 dark:text-lime-300',
            self::Sedang => 'bg-kunyit-soft text-amber-700 dark:bg-kunyit/20 dark:text-amber-300',
            self::Sulit => 'bg-cabai-soft text-cabai dark:bg-cabai/20 dark:text-red-300',
        };
    }

    /**
     * Semua nilai mentah, dipakai di migration enum() dan aturan validasi.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Pasangan value => label untuk <select> di form.
     *
     * @return array<string, string>
     */
    public static function options(): array
    {
        return array_combine(
            self::values(),
            array_map(fn (self $case): string => $case->label(), self::cases()),
        );
    }
}
