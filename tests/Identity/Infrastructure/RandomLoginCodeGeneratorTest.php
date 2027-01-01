<?php

declare(strict_types=1);

namespace App\Tests\Identity\Infrastructure;

use App\Identity\Domain\LoginChallenge;
use App\Identity\Infrastructure\RandomLoginCodeGenerator;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class RandomLoginCodeGeneratorTest extends TestCase
{
    #[Test]
    public function it_makes_a_challenge_id_that_a_login_challenge_accepts(): void
    {
        $challenge = LoginChallenge::open(new RandomLoginCodeGenerator()->newChallengeId(), null, 'hash', new DateTimeImmutable('2026-11-16T10:00:00+00:00'));

        $this->assertSame(32, \strlen($challenge->id()));
    }

    #[Test]
    public function it_never_repeats_a_challenge_id(): void
    {
        $generator = new RandomLoginCodeGenerator();

        $this->assertNotSame($generator->newChallengeId(), $generator->newChallengeId());
    }

    /**
     * A thousand codes almost surely include many with a leading zero, so a code without leading zeros or of another
     * length shows up.
     */
    #[Test]
    public function it_makes_codes_of_eight_digits_leading_zeros_included(): void
    {
        $generator = new RandomLoginCodeGenerator();
        $codes = [];
        for ($code = 1; $code <= 1000; ++$code) {
            $codes[] = $generator->newCode();
        }

        $this->assertSame([], \array_values(\array_filter($codes, static fn(string $code): bool => 1 !== \preg_match('/^\d{8}\z/', $code))));
        $this->assertGreaterThan(900, \count(\array_unique($codes)));
    }

    /**
     * A smaller range would leave the first digits at zero, and with it fewer codes to guess. A thousand codes miss a
     * digit at some place less than once in 10^43 runs.
     */
    #[Test]
    public function it_uses_every_digit_at_every_place_of_the_code(): void
    {
        $generator = new RandomLoginCodeGenerator();
        $digits = \array_fill(0, 8, []);
        for ($code = 1; $code <= 1000; ++$code) {
            foreach (\str_split($generator->newCode()) as $place => $digit) {
                $digits[$place][$digit] = true;
            }
        }

        $this->assertSame(\array_fill(0, 8, 10), \array_map(\count(...), $digits));
    }
}
