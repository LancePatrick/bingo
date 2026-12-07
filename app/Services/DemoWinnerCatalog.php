<?php
namespace App\Services;

/**
 * Demo-only activity catalog.
 * Never writes wallets, pools, commissions, bets, or reports.
 * Enabled only by config/bingo.php in local/testing environments.
 */
final class DemoWinnerCatalog
{
    public const NAMES = [
        'Adrian Aquino',
        'Aira Flores',
        'Alden Navarro',
        'Alyssa Santos',
        'Andre Castillo',
        'Angela Hernandez',
        'Anton Ramos',
        'Bea Valdez',
        'Carlo Domingo',
        'Camille Mendoza',
        'Christian Rodriguez',
        'Clarisse Cabrera',
        'Daniel Gomez',
        'Denise Pascual',
        'Dominic Torres',
        'Ella Dela Cruz',
        'Enzo Lopez',
        'Erika Rivera',
        'Francis Bautista',
        'Gab Garcia',
        'Gian Ocampo',
        'Hazel Soriano',
        'Ian Cruz',
        'Janelle Lim',
        'Jerome Reyes',
        'Jessa Aquino',
        'JM Flores',
        'Joshua Navarro',
        'Kath Santos',
        'Kenneth Castillo',
        'Kevin Hernandez',
        'Kim Ramos',
        'Kyle Valdez',
        'Lance Domingo',
        'Lara Mendoza',
        'Marco Rodriguez',
        'Mariel Cabrera',
        'Mark Gomez',
        'Mica Pascual',
        'Miguel Torres',
        'Nicole Dela Cruz',
        'Paolo Lopez',
        'Patricia Rivera',
        'Rafael Bautista',
        'Rhea Garcia',
        'Ryan Ocampo',
        'Sam Soriano',
        'Shane Cruz',
        'Trisha Lim',
        'Vince Reyes',
        'Adrian Castillo',
        'Aira Hernandez',
        'Alden Ramos',
        'Alyssa Valdez',
        'Andre Domingo',
        'Angela Mendoza',
        'Anton Rodriguez',
        'Bea Cabrera',
        'Carlo Gomez',
        'Camille Pascual',
        'Christian Torres',
        'Clarisse Dela Cruz',
        'Daniel Lopez',
        'Denise Rivera',
        'Dominic Bautista',
        'Ella Garcia',
        'Enzo Ocampo',
        'Erika Soriano',
        'Francis Cruz',
        'Gab Lim',
        'Gian Reyes',
        'Hazel Aquino',
        'Ian Flores',
        'Janelle Navarro',
        'Jerome Santos',
        'Jessa Castillo',
        'JM Hernandez',
        'Joshua Ramos',
        'Kath Valdez',
        'Kenneth Domingo',
        'Kevin Mendoza',
        'Kim Rodriguez',
        'Kyle Cabrera',
        'Lance Gomez',
        'Lara Pascual',
        'Marco Torres',
        'Mariel Dela Cruz',
        'Mark Lopez',
        'Mica Rivera',
        'Miguel Bautista',
        'Nicole Garcia',
        'Paolo Ocampo',
        'Patricia Soriano',
        'Rafael Cruz',
        'Rhea Lim',
        'Ryan Reyes',
        'Sam Aquino',
        'Shane Flores',
        'Trisha Navarro',
        'Vince Santos'
    ];

    public const FIXED_PRIZES_CENTS = [
        'corners' => 5000,
        'line' => 5000,
        'x' => 7000,
        'checkered' => 8000,
        'plus' => 10000,
        'blackout' => 20000,
    ];

    private const PATTERNS = ['corners','line','x','checkered','plus','blackout'];

    /** Mask display-only names without changing any account or settlement record. */
    public static function maskedDisplayName(string $fullName): string
    {
        $normalized = trim(preg_replace('/\s+/u', ' ', $fullName) ?? $fullName);
        $first = explode(' ', $normalized, 2)[0] ?: 'Player';
        return $first . ' *******';
    }

    public static function forRound(int $roundId, string $roundPattern = 'all'): array
    {
        $pattern = $roundPattern !== 'all' && isset(self::FIXED_PRIZES_CENTS[$roundPattern])
            ? $roundPattern
            : self::PATTERNS[($roundId * 5 + 1) % count(self::PATTERNS)];
        $name = self::NAMES[($roundId * 37 + 11) % count(self::NAMES)];

        return [
            'type' => 'card',
            'card_id' => 900000 + $roundId,
            'player_name' => self::maskedDisplayName($name),
            'pattern' => $pattern,
            'numbers' => self::card($roundId),
            'prize_cents' => self::FIXED_PRIZES_CENTS[$pattern],
            'demo' => true,
        ];
    }

    /** Six independent preview results, never financial settlements. */
    public static function forAllPatterns(int $roundId): array
    {
        $results = [];
        foreach (self::PATTERNS as $index => $pattern) {
            $winner = self::forRound($roundId + ($index * 101), $pattern);
            $winner['card_id'] = 900000 + ($roundId * 10) + $index;
            $winner['round_id'] = $roundId;
            $results[] = $winner;
        }
        return $results;
    }

    /** Generate a stable valid 75-ball Bingo card for the same round. */
    private static function card(int $seed): array
    {
        $numbers = [];
        for ($column = 0; $column < 5; $column++) {
            $start = $column * 15 + 1;
            $pool = range($start, $start + 14);
            // Deterministic Fisher-Yates; no runtime randomness and no DB impact.
            $state = ($seed + 1) * (97 + $column * 13);
            for ($i = count($pool) - 1; $i > 0; $i--) {
                $state = (1103515245 * $state + 12345) & 0x7fffffff;
                $j = $state % ($i + 1);
                [$pool[$i], $pool[$j]] = [$pool[$j], $pool[$i]];
            }
            $pick = array_slice($pool, 0, 5);
            for ($row = 0; $row < 5; $row++) $numbers[$row * 5 + $column] = $pick[$row];
        }
        ksort($numbers);
        $numbers = array_values($numbers);
        $numbers[12] = 0;
        return $numbers;
    }
}
