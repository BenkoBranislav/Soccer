<?php namespace BranislavBenko\Football\Tests\Unit;

use PHPUnit\Framework\TestCase;
use BranislavBenko\Football\Classes\PlayerRating;

/**
 * PlayerRatingTest covers the pure scoring logic in the PlayerRating class.
 *
 * This class has no framework/database dependencies, so it extends the plain
 * PHPUnit TestCase and loads the class directly. It is the fastest, most
 * deterministic part of the suite and documents the exact rating formula.
 */
class PlayerRatingTest extends TestCase
{
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../classes/PlayerRating.php';
    }

    // ---------------------------------------------------------------------
    // Guard clauses
    // ---------------------------------------------------------------------

    /** @dataProvider invalidTeamProvider */
    public function testInvalidTeamReturnsZero(string $team): void
    {
        $this->assertSame(0.0, PlayerRating::calculate($team, 2, 3, 1));
    }

    public static function invalidTeamProvider(): array
    {
        return [
            'empty'   => [''],
            'bench'   => ['bench'],
            'green'   => ['green'],
            'uppercase Red' => ['Red'],
        ];
    }

    // ---------------------------------------------------------------------
    // Result bonus: win / draw / loss
    // ---------------------------------------------------------------------

    public function testWinWithGoalsAndNoPlayerCounts(): void
    {
        // red wins 3-1, player scored 2 of the team's 3 goals
        // 6 + 1.0(win) + 1.333(share) + 0.7(count) + 0.24(attack) = 9.2733 -> 9.3
        $this->assertSame(9.3, PlayerRating::calculate('red', 2, 3, 1));
    }

    public function testGoallessDraw(): void
    {
        // 2-2 draw, player scored 0
        // 6 + 0.3(draw) + 0(share) + 0(count) + 0.16(attack) = 6.46 -> 6.5
        $this->assertSame(6.5, PlayerRating::calculate('red', 0, 2, 2));
    }

    public function testPlainLossNoGoals(): void
    {
        // red loses 0-2, no goals, small margin (no blowout)
        // 6 - 0.8(loss) + 0 + 0 + 0(attack, 0 goals) = 5.2
        $this->assertSame(5.2, PlayerRating::calculate('red', 0, 0, 2));
    }

    // ---------------------------------------------------------------------
    // Blowout penalty
    // ---------------------------------------------------------------------

    public function testHeavyBlowoutPenalty(): void
    {
        // red loses 0-8 -> margin 8 >= 7 -> -1.0 blowout
        // 6 - 0.8 - 1.0 = 4.2
        $this->assertSame(4.2, PlayerRating::calculate('red', 0, 0, 8));
    }

    public function testMediumBlowoutPenalty(): void
    {
        // red loses 4-9 with 2 personal goals -> margin 5 (>=4) -> -0.5
        // 6 - 0.8 + 1.0(share 2/4*2) + 0.7(count) + 0.32(attack) - 0.5 = 6.72 -> 6.7
        $this->assertSame(6.7, PlayerRating::calculate('red', 2, 4, 9));
    }

    public function testNoBlowoutAtMarginThree(): void
    {
        // margin of 3 must NOT trigger any blowout penalty
        $withMargin3 = PlayerRating::calculate('red', 0, 0, 3);
        // 6 - 0.8 + 0 + 0 + 0 = 5.2 (no penalty)
        $this->assertSame(5.2, $withMargin3);
    }

    // ---------------------------------------------------------------------
    // Player-count modifier (outnumbered bonus / advantage penalty)
    // ---------------------------------------------------------------------

    public function testOutnumberedTeamGetsCappedBonus(): void
    {
        // red 5 vs yellow 11 -> (11-5)*0.4 = 2.4 -> capped to +1.2
        // big win, many goals -> clamps to ceiling 10.0
        $this->assertSame(10.0, PlayerRating::calculate('red', 10, 10, 0, 5, 11));
    }

    public function testTeamWithMorePlayersGetsCappedPenalty(): void
    {
        // 1-1 draw, red 11 vs yellow 7 -> (7-11)*0.4 = -1.6 -> capped to -1.2
        // 6 + 0.3(draw) + 0 + 0 + 0.08(attack) - 1.2 = 5.18 -> 5.2
        $this->assertSame(5.2, PlayerRating::calculate('red', 0, 1, 1, 11, 7));
    }

    public function testPlayerCountModifierIgnoredWhenEitherSideZero(): void
    {
        // yellowPlayers = 0 -> modifier disabled even though redPlayers is set
        $withZeroOpp = PlayerRating::calculate('red', 0, 1, 1, 11, 0);
        // same as no counts: 6 + 0.3 + 0.08 = 6.38 -> 6.4
        $this->assertSame(6.4, $withZeroOpp);
    }

    // ---------------------------------------------------------------------
    // Symmetry between teams
    // ---------------------------------------------------------------------

    public function testYellowPerspectiveMirrorsRed(): void
    {
        // Same match from yellow's side: yellow wins 3-1, player scored 2
        $red = PlayerRating::calculate('red', 2, 3, 1);
        $yellow = PlayerRating::calculate('yellow', 2, 1, 3);
        $this->assertSame($red, $yellow);
    }

    // ---------------------------------------------------------------------
    // Clamping
    // ---------------------------------------------------------------------

    public function testRatingNeverExceedsTen(): void
    {
        $rating = PlayerRating::calculate('red', 50, 50, 0, 1, 11);
        $this->assertLessThanOrEqual(10.0, $rating);
        $this->assertSame(10.0, $rating);
    }

    public function testRatingNeverBelowOne(): void
    {
        // worst realistic case: loss + max blowout + max advantage penalty, no goals
        $rating = PlayerRating::calculate('red', 0, 0, 20, 11, 4);
        $this->assertGreaterThanOrEqual(1.0, $rating);
    }

    public function testResultIsRoundedToOneDecimal(): void
    {
        $rating = PlayerRating::calculate('red', 1, 3, 1);
        $this->assertSame(round($rating, 1), $rating);
    }

    // ---------------------------------------------------------------------
    // classFor() thresholds
    // ---------------------------------------------------------------------

    /** @dataProvider classForProvider */
    public function testClassForThresholds(float $rating, string $expected): void
    {
        $this->assertSame($expected, PlayerRating::classFor($rating));
    }

    public static function classForProvider(): array
    {
        return [
            'elite at 9.5'  => [9.5, 'rating-elite'],
            'elite above'   => [10.0, 'rating-elite'],
            'great at 9.0'  => [9.0, 'rating-great'],
            'great below elite' => [9.4, 'rating-great'],
            'good at 8.0'   => [8.0, 'rating-good'],
            'ok at 7.0'     => [7.0, 'rating-ok'],
            'warn at 6.0'   => [6.0, 'rating-warn'],
            'poor at 5.0'   => [5.0, 'rating-poor'],
            'bad at 4.0'    => [4.0, 'rating-bad'],
            'awful below 4' => [3.9, 'rating-awful'],
            'awful at zero' => [0.0, 'rating-awful'],
        ];
    }
}
