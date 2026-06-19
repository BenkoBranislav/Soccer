<?php namespace BranislavBenko\Football\Tests\Models;

use BranislavBenko\Football\Tests\FootballTestCase;
use BranislavBenko\Football\Models\Player;

class SchemaSmokeTest extends FootballTestCase
{
    public function testAllPluginTablesAreCreated(): void
    {
        $this->assertTrue($this->tablesExist(), 'All four plugin tables should exist');
    }

    public function testCanPersistAndReadAPlayer(): void
    {
        $player = new Player;
        $player->full_name = 'Test Hráč';
        $player->slug = 'test-hrac';
        $player->save();

        $this->assertNotNull($player->id);
        $this->assertSame(1, Player::count());
    }
}
