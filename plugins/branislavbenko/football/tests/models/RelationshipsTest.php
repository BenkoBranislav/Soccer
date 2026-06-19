<?php namespace BranislavBenko\Football\Tests\Models;

use BranislavBenko\Football\Tests\FootballTestCase;
use BranislavBenko\Football\Models\MatchModel;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Models\MatchPlayer;

class RelationshipsTest extends FootballTestCase
{
    protected function makePlayer(string $name, string $slug): Player
    {
        return Player::create(['full_name' => $name, 'slug' => $slug]);
    }

    protected function makeMatch(int $red = 2, int $yellow = 1): MatchModel
    {
        $m = new MatchModel;
        $m->match_date = '2026-05-01';
        $m->score_red = $red;
        $m->score_yellow = $yellow;
        $m->save();
        return $m;
    }

    public function testMatchPlayersBelongsToManyWithPivotData(): void
    {
        $match = $this->makeMatch();
        $red = $this->makePlayer('Red One', 'red-one');
        $yellow = $this->makePlayer('Yellow One', 'yellow-one');

        // This mirrors what MatchEntry::onSaveMatch does via sync()
        $match->players()->sync([
            $red->id    => ['team' => 'red', 'goals' => 2, 'assists' => 0, 'starter' => true],
            $yellow->id => ['team' => 'yellow', 'goals' => 1, 'assists' => 1, 'starter' => true],
        ]);

        $players = $match->fresh()->players;
        $this->assertCount(2, $players);

        $redLoaded = $players->firstWhere('id', $red->id);
        $this->assertSame('red', $redLoaded->pivot->team);
        $this->assertSame(2, (int) $redLoaded->pivot->goals);
    }

    public function testPlayerMatchesInverseRelationship(): void
    {
        $match = $this->makeMatch();
        $player = $this->makePlayer('Two Way', 'two-way');

        $match->players()->sync([
            $player->id => ['team' => 'red', 'goals' => 0, 'assists' => 0, 'starter' => false],
        ]);

        $this->assertCount(1, $player->fresh()->matches);
        $this->assertSame($match->id, $player->fresh()->matches->first()->id);
    }

    public function testMatchPlayerBelongsToBothSides(): void
    {
        $match = $this->makeMatch();
        $player = $this->makePlayer('Link Player', 'link-player');

        $link = MatchPlayer::create([
            'match_id'  => $match->id,
            'player_id' => $player->id,
            'team'      => 'yellow',
            'goals'     => 1,
            'assists'   => 0,
            'starter'   => true,
        ]);

        $this->assertSame($match->id, $link->match->id);
        $this->assertSame($player->id, $link->player->id);
    }

    public function testPivotUniqueConstraintPreventsDuplicatePlayerPerMatch(): void
    {
        $match = $this->makeMatch();
        $player = $this->makePlayer('Dup Player', 'dup-player');

        MatchPlayer::create([
            'match_id' => $match->id, 'player_id' => $player->id, 'team' => 'red',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);
        MatchPlayer::create([
            'match_id' => $match->id, 'player_id' => $player->id, 'team' => 'yellow',
        ]);
    }

    public function testMatchLinksHasManyRelationship(): void
    {
        $match = $this->makeMatch();
        $p1 = $this->makePlayer('Hm One', 'hm-one');
        $p2 = $this->makePlayer('Hm Two', 'hm-two');

        foreach ([$p1, $p2] as $p) {
            MatchPlayer::create([
                'match_id' => $match->id, 'player_id' => $p->id, 'team' => 'red',
            ]);
        }

        $this->assertCount(2, $match->fresh()->match_links);
        // Each player has exactly one link row for this match
        $this->assertCount(1, $p1->fresh()->match_links);
    }
}
