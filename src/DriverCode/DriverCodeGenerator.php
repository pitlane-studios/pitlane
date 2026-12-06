<?php

declare(strict_types=1);

/*
 * This file is part of Pitlane.
 *
 * (c) Maxime Valin
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace App\DriverCode;

use Generator;

use function Symfony\Component\String\u;

/**
 * Derives the 3-letter driver code that stands in for a user's avatar (MOR, BEL...), the way a
 * timing screen abbreviates a driver: from the name, uppercased, accents dropped, letters only.
 *
 * Pure and static so the migration that back-fills existing accounts uses the very same rule.
 */
final class DriverCodeGenerator
{
    public const string PATTERN = '/^[A-Z]{3}\z/';

    private const string ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * The first candidate code that $isTaken does not reject.
     *
     * @param callable(string): bool $isTaken
     */
    public static function derive(string $name, callable $isTaken): string
    {
        foreach (self::candidates($name) as $candidate) {
            if (!$isTaken($candidate)) {
                return $candidate;
            }
        }

        // Unreachable in practice: it would take all 17 576 codes to be taken.
        return self::candidates($name)->current();
    }

    /**
     * Codes in order of preference, without repeats: the first three letters, then the first letter
     * with any two later letters of the name (in order), then the first two letters with any letter,
     * then the first letter with any two letters, then any code at all.
     *
     * @return Generator<int, string>
     */
    public static function candidates(string $name): Generator
    {
        $letters = str_pad(u($name)->ascii()->upper()->replaceMatches('/[^A-Z]/', '')->toString(), 3, 'X');
        $first = $letters[0];
        $seen = [];

        $length = \strlen($letters);
        for ($second = 1; $second < $length; ++$second) {
            for ($third = $second + 1; $third < $length; ++$third) {
                yield from self::unseen($first.$letters[$second].$letters[$third], $seen);
            }
        }

        foreach (str_split(self::ALPHABET) as $letter) {
            yield from self::unseen($first.$letters[1].$letter, $seen);
        }

        foreach (str_split(self::ALPHABET) as $secondLetter) {
            foreach (str_split(self::ALPHABET) as $thirdLetter) {
                yield from self::unseen($first.$secondLetter.$thirdLetter, $seen);
            }
        }

        foreach (str_split(self::ALPHABET) as $firstLetter) {
            foreach (str_split(self::ALPHABET) as $secondLetter) {
                foreach (str_split(self::ALPHABET) as $thirdLetter) {
                    yield from self::unseen($firstLetter.$secondLetter.$thirdLetter, $seen);
                }
            }
        }
    }

    /**
     * @param array<string, true> $seen
     *
     * @return Generator<int, string>
     */
    private static function unseen(string $candidate, array &$seen): Generator
    {
        if (!isset($seen[$candidate])) {
            $seen[$candidate] = true;

            yield $candidate;
        }
    }
}
