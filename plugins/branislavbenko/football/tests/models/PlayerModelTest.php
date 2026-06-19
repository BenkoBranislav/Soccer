<?php namespace BranislavBenko\Football\Tests\Models;

use Illuminate\Database\QueryException;
use BranislavBenko\Football\Tests\FootballTestCase;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Models\PlayerStat;

class PlayerModelTest extends FootballTestCase
{
    public function testPlayerPersistsItsFields(): void
    {
        $player = Player::create([
            'full_name' => 'Marek Hamšík',
            'slug'      => 'marek-hamsik',
            'position'  => 'midfield',
        ]);

        $fresh = Player::find($player->id);
        $this->assertSame('Marek Hamšík', $fresh->full_name);
        $this->assertSame('marek-hamsik', $fresh->slug);
        $this->assertSame('midfield', $fresh->position);
    }

    /**
     * REGRESSION GUARD for a real bug.
     *
     * The Player model declares `public $slugs = [...]` but does NOT
     * `use \October\Rain\Database\Traits\Sluggable;`, so the slug is never
     * auto-generated. Combined with the NOT NULL + unique `slug` column, the
     * component handler MatchEntry::onAddPlayer (which calls
     * Player::create(['full_name' => ...]) without a slug) fails in production.
     *
     * This test pins the current broken behavior. Once the Sluggable trait is
     * added to the model, replace the expectException with an assertion that a
     * slug was generated from full_name.
     */
    public function testCreatingPlayerWithoutSlugCurrentlyFails(): void
    {
        $this->expectException(QueryException::class);

        Player::create(['full_name' => 'No Slug Player']);
    }

    public function testStatsHasOneRelationship(): void
    {
        $player = Player::create([
            'full_name' => 'Player With Stats',
            'slug'      => 'player-with-stats',
        ]);

        PlayerStat::create([
            'player_id'      => $player->id,
            'matches_played' => 5,
            'goals'          => 3,
            'assists'        => 2,
        ]);

        $this->assertInstanceOf(PlayerStat::class, $player->stats);
        $this->assertSame(3, (int) $player->stats->goals);
        $this->assertSame(5, (int) $player->stats->matches_played);
    }
}
