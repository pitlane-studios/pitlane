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

namespace App\Tests\DriverCode;

use App\DriverCode\DriverCodeGenerator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DriverCodeGeneratorTest extends TestCase
{
    #[DataProvider('provideValidCodes')]
    public function test_the_pattern_accepts_exactly_three_uppercase_letters(string $code): void
    {
        self::assertMatchesRegularExpression(DriverCodeGenerator::PATTERN, $code);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideValidCodes(): iterable
    {
        yield 'lower bound' => ['AAA'];
        yield 'upper bound' => ['ZZZ'];
        yield 'mixed' => ['MAX'];
    }

    #[DataProvider('provideInvalidCodes')]
    public function test_the_pattern_rejects_anything_else(string $code): void
    {
        self::assertDoesNotMatchRegularExpression(DriverCodeGenerator::PATTERN, $code);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidCodes(): iterable
    {
        yield 'too short' => ['AB'];
        yield 'too long' => ['ABCD'];
        yield 'lowercase' => ['abc'];
        yield 'digit' => ['AB1'];
        yield 'empty' => [''];
        yield 'leading space' => [' ABC'];
        yield 'trailing space' => ['ABC '];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('provideCandidateSequences')]
    public function test_candidates_start_with_the_expected_codes(string $name, int $offset, array $expected): void
    {
        $candidates = \array_slice(iterator_to_array(DriverCodeGenerator::candidates($name), false), $offset, \count($expected));

        self::assertSame($expected, $candidates);
    }

    /**
     * @return iterable<string, array{string, int, list<string>}>
     */
    public static function provideCandidateSequences(): iterable
    {
        yield 'first letter then ordered pairs of later letters' => ['Max Verstappen', 0, ['MAX', 'MAV', 'MAE', 'MAR']];
        yield 'accents are dropped' => ['Éloïse', 0, ['ELO', 'ELI', 'ELS', 'ELE', 'EOI']];
        yield 'ordered pairs cover the third letter before the second advances' => ['ABCD', 0, ['ABC', 'ABD', 'ACD', 'ABA', 'ABB']];
        yield 'lowercase is uppercased' => ['jo', 0, ['JOX', 'JOA', 'JOB', 'JOC']];
        yield 'a short name is padded with X' => ['A', 0, ['AXX', 'AXA', 'AXB']];
        yield 'an empty name becomes XXX' => ['', 0, ['XXX', 'XXA', 'XXB']];
        yield 'digits and punctuation are stripped' => ['42', 0, ['XXX', 'XXA', 'XXB']];
        yield 'non letters inside a name are stripped' => ["O'Brien-2", 0, ['OBR', 'OBI', 'OBE', 'OBN']];
        yield 'repeated letters are not yielded twice' => ['AAAA', 0, ['AAA', 'AAB', 'AAC']];
        yield 'second letter sweep skips the code already offered' => ['Jo', 24, ['JOY', 'JOZ', 'JAA']];
    }

    public function test_candidates_cover_every_code_exactly_once(): void
    {
        $candidates = iterator_to_array(DriverCodeGenerator::candidates('Max Verstappen'), false);

        self::assertCount(17576, $candidates);
        self::assertCount(17576, array_unique($candidates));
        self::assertSame('ZZZ', $candidates[17575]);
    }

    public function test_candidates_only_yield_codes_matching_the_pattern(): void
    {
        $candidates = iterator_to_array(DriverCodeGenerator::candidates('Éloïse 42'), false);

        $matching = preg_grep(DriverCodeGenerator::PATTERN, $candidates);

        self::assertIsArray($matching);
        self::assertCount(17576, $matching);
    }

    /**
     * @param list<string> $taken
     */
    #[DataProvider('provideTakenSets')]
    public function test_derive_returns_the_first_code_that_is_not_taken(string $name, array $taken, string $expected): void
    {
        $code = DriverCodeGenerator::derive($name, static fn (string $candidate): bool => \in_array($candidate, $taken, true));

        self::assertSame($expected, $code);
    }

    /**
     * @return iterable<string, array{string, list<string>, string}>
     */
    public static function provideTakenSets(): iterable
    {
        yield 'nothing taken' => ['Max Verstappen', [], 'MAX'];
        yield 'first taken' => ['Max Verstappen', ['MAX'], 'MAV'];
        yield 'first two taken' => ['Max Verstappen', ['MAX', 'MAV'], 'MAE'];
        yield 'an unrelated code is ignored' => ['Max Verstappen', ['ZZZ'], 'MAX'];
        yield 'falls through to the sweep of the third letter' => ['Max', ['MAX'], 'MAA'];

        // "Q" pads to QXX; the QX? sweep comes first, then Q + AA–ZZ, then AAA–ZZZ.
        $alphabet = range('A', 'Z');
        $qxCodes = array_map(static fn (string $letter): string => \sprintf('QX%s', $letter), $alphabet);
        $qCodes = [];
        foreach ($alphabet as $second) {
            foreach ($alphabet as $third) {
                $qCodes[] = \sprintf('Q%s%s', $second, $third);
            }
        }

        $aaCodes = array_map(static fn (string $letter): string => \sprintf('AA%s', $letter), $alphabet);

        yield 'the first-letter sweep advances the third letter first' => ['Q', [...$qxCodes, 'QAA'], 'QAB'];
        yield 'the full sweep advances the third letter first' => ['Q', [...$qCodes, 'AAA'], 'AAB'];
        yield 'the full sweep advances the second letter before the first' => ['Q', [...$qCodes, ...$aaCodes], 'ABA'];
    }

    public function test_derive_asks_about_each_candidate_in_order_and_stops_at_the_free_one(): void
    {
        $asked = [];

        DriverCodeGenerator::derive('Max Verstappen', static function (string $candidate) use (&$asked): bool {
            $asked[] = $candidate;

            return 'MAE' !== $candidate;
        });

        self::assertSame(['MAX', 'MAV', 'MAE'], $asked);
    }

    public function test_derive_falls_back_to_the_first_candidate_when_every_code_is_taken(): void
    {
        self::assertSame('MAX', DriverCodeGenerator::derive('Max Verstappen', static fn (string $candidate): bool => true));
    }
}
