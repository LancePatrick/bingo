<?php

declare(strict_types=1);

namespace App\Services\BingoV15;

use InvalidArgumentException;

final class PatternRules
{
    public static function masks(string $pattern): array
    {
        return match ($pattern) {
            'corners' => ['four_corners' => [0, 4, 20, 24], 'outer_box' => array_values(array_filter(range(0, 24), fn($i) => intdiv($i, 5) === 0 || intdiv($i, 5) === 4 || $i % 5 === 0 || $i % 5 === 4))],
            'line' => self::straightMasks(),
            'x' => ['x' => [0, 4, 6, 8, 12, 16, 18, 20, 24]],
            'checkered' => ['checkered' => array_values(array_filter(range(0, 24), fn($i) => (intdiv($i, 5) + $i % 5) % 2 === 0))],
            'plus' => ['plus' => array_values(array_filter(range(0, 24), fn($i) => intdiv($i, 5) === 2 || $i % 5 === 2))],
            'blackout' => ['blackout' => range(0, 24)],
            default => throw new InvalidArgumentException('Unknown pattern ' . $pattern),
        };
    }

    public static function winningVariant(string $pattern, array $card, array $draws, ?string $selectedVariant = null, int $checkeredCutoff = 47): ?string
    {
        if (count($card) !== 25 || $checkeredCutoff < 1 || $checkeredCutoff > 75) {
            throw new InvalidArgumentException('Card must contain 25 cells and cutoff must be 1..75.');
        }
        $masks = self::masks($pattern);
        if ($selectedVariant !== null) {
            if (!array_key_exists($selectedVariant, $masks)) {
                throw new InvalidArgumentException('Selected variant is not available in this pattern.');
            }
            $masks = [$selectedVariant => $masks[$selectedVariant]];
        }
        $eligibleDraws = $pattern === 'checkered' ? array_slice($draws, 0, $checkeredCutoff) : $draws;
        $hits = array_fill_keys(array_map('intval', $eligibleDraws), true);
        foreach ($masks as $variant => $indices) {
            $won = true;
            foreach ($indices as $index) {
                if ($index === 12) {
                    continue;
                }
                $number = $card[$index];
                if (!is_int($number) || $number < 1 || $number > 75 || !isset($hits[$number])) {
                    $won = false;
                    break;
                }
            }
            if ($won) {
                return $variant;
            }
        }
        return null;
    }

    public static function starTriggered(array $card, int $starIndex, int $newBall): bool
    {
        return count($card) === 25 && $starIndex >= 0 && $starIndex < 25
            && $starIndex !== 12 && isset($card[$starIndex]) && is_int($card[$starIndex])
            && $card[$starIndex] === $newBall;
    }

    private static function straightMasks(): array
    {
        $masks = [];
        for ($i = 0; $i < 5; $i++) {
            $masks['row_' . $i] = range(5 * $i, 5 * $i + 4);
            $masks['column_' . $i] = [$i, $i + 5, $i + 10, $i + 15, $i + 20];
        }
        $masks['diagonal_a'] = [0, 6, 12, 18, 24];
        $masks['diagonal_b'] = [4, 8, 12, 16, 20];
        return $masks;
    }
}
