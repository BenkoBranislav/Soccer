<?php namespace BranislavBenko\Football\Tests\Components;

use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use BranislavBenko\Football\Tests\FootballTestCase;
use BranislavBenko\Football\Components\MatchEntry;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Models\MatchModel;

/**
 * MatchEntryTest exercises the data-entry AJAX handlers as close to end-to-end
 * as possible: it instantiates the real component and invokes the handlers with
 * a crafted request, then asserts the persisted result / behavior.
 *
 * These tests double as documentation of two CRITICAL issues:
 *  - Authorization is a plain request flag `admin=1` (no real auth).
 *  - Both write paths currently throw in production (slug + wrong date column).
 */
class MatchEntryTest extends FootballTestCase
{
    protected function makeComponent(): MatchEntry
    {
        return new MatchEntry(null, []);
    }

    protected function setRequest(array $params): void
    {
        $this->app->instance('request', Request::create('/', 'POST', $params));
    }

    // ---------------------------------------------------------------------
    // Authorization gate (the only access control that exists today)
    // ---------------------------------------------------------------------

    public function testOnSaveMatchRejectsRequestWithoutAdminFlag(): void
    {
        $this->setRequest(['date' => '2026-05-01']);

        $result = $this->makeComponent()->onSaveMatch();

        $this->assertSame('error', $result['status']);
        $this->assertSame('Nemáš oprávnenie.', $result['message']);
        $this->assertSame(0, MatchModel::count());
    }

    public function testOnAddPlayerRejectsRequestWithoutAdminFlag(): void
    {
        $this->setRequest(['full_name' => 'Somebody']);

        $result = $this->makeComponent()->onAddPlayer();

        $this->assertSame('error', $result['status']);
        $this->assertSame(0, Player::count());
    }

    /**
     * Demonstrates the authorization bypass: a plain `admin=1` request field is
     * enough to get past the gate. We prove the gate is passed by reaching the
     * (separate) persistence bug below instead of the "Nemáš oprávnenie." error.
     */
    public function testAdminFlagInRequestBypassesTheGate(): void
    {
        $this->setRequest(['admin' => '1', 'full_name' => 'Bypass Player']);

        // If the gate had blocked us, onAddPlayer would return an error array.
        // Instead it proceeds to Player::create() and hits the slug bug -> throws.
        $this->expectException(QueryException::class);
        $this->makeComponent()->onAddPlayer();
    }

    // ---------------------------------------------------------------------
    // REGRESSION GUARDS: both write paths are currently broken
    // ---------------------------------------------------------------------

    /**
     * BUG: onAddPlayer calls Player::create(['full_name' => ...]) with no slug,
     * but the model lacks the Sluggable trait and `slug` is NOT NULL. Adding a
     * player therefore fails in production. Once fixed (add Sluggable trait),
     * change this to assert a player row was created with a generated slug.
     */
    public function testOnAddPlayerCurrentlyFailsBecauseOfMissingSlug(): void
    {
        $this->setRequest(['admin' => '1', 'full_name' => 'New Player']);

        $this->expectException(QueryException::class);
        $this->makeComponent()->onAddPlayer();
    }

    /**
     * BUG: onSaveMatch sets $match->date, but the column is `match_date`.
     * Saving a match therefore fails in production with "no column named date".
     * Once fixed (use match_date), change this to assert the match + pivot rows.
     */
    public function testOnSaveMatchCurrentlyFailsBecauseOfWrongDateColumn(): void
    {
        $this->setRequest([
            'admin'        => '1',
            'date'         => '2026-05-01',
            'score_red'    => 3,
            'score_yellow' => 2,
            'players'      => [],
        ]);

        $this->expectException(QueryException::class);
        $this->makeComponent()->onSaveMatch();
    }
}
