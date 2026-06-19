<?php namespace BranislavBenko\Football\Tests\Models;

use BranislavBenko\Football\Tests\FootballTestCase;
use BranislavBenko\Football\Models\MatchModel;

class MatchModelTest extends FootballTestCase
{
    public function testMatchPersistsScoreAndDate(): void
    {
        $match = new MatchModel;
        $match->match_date = '2026-05-01';
        $match->score_red = 3;
        $match->score_yellow = 2;
        $match->save();

        $fresh = MatchModel::find($match->id);
        $this->assertSame(3, (int) $fresh->score_red);
        $this->assertSame(2, (int) $fresh->score_yellow);
    }

    public function testMatchDateIsCastToCarbon(): void
    {
        $match = new MatchModel;
        $match->match_date = '2026-05-01';
        $match->score_red = 1;
        $match->score_yellow = 1;
        $match->save();

        // $dates = ['match_date'] should expose a Carbon instance
        $this->assertInstanceOf(\Carbon\Carbon::class, $match->fresh()->match_date);
        $this->assertSame('2026-05-01', $match->fresh()->match_date->format('Y-m-d'));
    }

    /**
     * REGRESSION GUARD for a real bug.
     *
     * MatchModel::$fillable lists 'date', but the actual column is 'match_date'
     * (and 'match_date' is NOT in $fillable). So mass-assigning per the model's
     * own $fillable tries to insert a non-existent 'date' column and THROWS.
     * The real match_date column can never be mass-assigned at all.
     *
     * This pins the broken behavior. Fix: change $fillable 'date' -> 'match_date',
     * then this test should assert match_date is populated instead.
     */
    public function testFillableUsesWrongDateColumnAndBreaksMassAssignment(): void
    {
        $this->expectException(\Illuminate\Database\QueryException::class);

        MatchModel::create([
            'date'         => '2026-05-01',
            'score_red'    => 0,
            'score_yellow' => 0,
        ]);
    }
}
