<?php namespace BranislavBenko\Football\Classes;

class PlayerRating
{
    public static function calculate(
        string $team,
        int $playerGoals,
        int $scoreRed,
        int $scoreYellow,
        int $redPlayers = 0,
        int $yellowPlayers = 0
    ): float
    {
        if (!in_array($team, ['red', 'yellow'], true)) {
            return 0.0;
        }

        $teamGoals = $team === 'red' ? $scoreRed : $scoreYellow;
        $opponentGoals = $team === 'red' ? $scoreYellow : $scoreRed;
        $teamPlayers = $team === 'red' ? $redPlayers : $yellowPlayers;
        $opponentPlayers = $team === 'red' ? $yellowPlayers : $redPlayers;

        $resultBonus = -0.8;
        if ($teamGoals > $opponentGoals) {
            $resultBonus = 1.0;
        }
        elseif ($teamGoals === $opponentGoals) {
            $resultBonus = 0.3;
        }

        $goalShareBonus = $teamGoals > 0 ? min(($playerGoals / $teamGoals) * 2.0, 2.0) : 0.0;
        $goalCountBonus = min($playerGoals * 0.35, 1.4);
        $teamAttackBonus = min($teamGoals * 0.08, 0.6);

        $lossMargin = max($opponentGoals - $teamGoals, 0);
        $blowoutPenalty = 0.0;
        if ($lossMargin >= 7) {
            $blowoutPenalty = 1.0;
        }
        elseif ($lossMargin >= 4) {
            $blowoutPenalty = 0.5;
        }

        $playerCountModifier = 0.0;
        if ($teamPlayers > 0 && $opponentPlayers > 0) {
            $playerCountModifier = max(-1.2, min(1.2, ($opponentPlayers - $teamPlayers) * 0.4));
        }

        $rating = 6.0 + $resultBonus + $goalShareBonus + $goalCountBonus + $teamAttackBonus + $playerCountModifier - $blowoutPenalty;

        return round(max(1.0, min(10.0, $rating)), 1);
    }

    public static function classFor(float $rating): string
    {
        if ($rating >= 9.5) {
            return 'rating-elite';
        }
        if ($rating >= 9.0) {
            return 'rating-great';
        }
        if ($rating >= 8.0) {
            return 'rating-good';
        }
        if ($rating >= 7.0) {
            return 'rating-ok';
        }
        if ($rating >= 6.0) {
            return 'rating-warn';
        }
        if ($rating >= 5.0) {
            return 'rating-poor';
        }
        if ($rating >= 4.0) {
            return 'rating-bad';
        }

        return 'rating-awful';
    }
}
