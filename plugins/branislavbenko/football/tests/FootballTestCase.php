<?php namespace BranislavBenko\Football\Tests;

use Schema;
use PluginTestCase;

/**
 * FootballTestCase is the base for all database-backed tests in this plugin.
 *
 * It deliberately disables October's automatic plugin migration ($autoMigrate)
 * because the plugin's version.yaml contains broken builder migrations
 * (v1.0.5-v1.0.8 rename/add columns that already exist on a fresh database,
 * so a clean migrate throws). Instead we build the schema directly from the
 * canonical create_* migration files, which are correct and self-consistent.
 *
 * This keeps the test suite runnable today and decoupled from the migration
 * history, while still exercising the real model definitions.
 */
abstract class FootballTestCase extends PluginTestCase
{
    /** @var bool skip the broken version.yaml migrations */
    protected $autoMigrate = false;

    public function setUp(): void
    {
        parent::setUp();
        $this->buildSchema();
    }

    /**
     * buildSchema runs the canonical create_* migrations to provision the
     * four plugin tables on the in-memory sqlite database.
     */
    protected function buildSchema(): void
    {
        $updates = __DIR__ . '/../updates/';

        require_once $updates . 'create_players_table.php';
        require_once $updates . 'create_matches_table.php';
        require_once $updates . 'create_match_players_table.php';
        require_once $updates . 'create_player_stats_table.php';

        (new \BranislavBenko\Football\Updates\CreatePlayersTable)->up();
        (new \BranislavBenko\Football\Updates\CreateMatchesTable)->up();
        (new \BranislavBenko\Football\Updates\CreateMatchPlayersTable)->up();
        (new \BranislavBenko\Football\Updates\CreatePlayerStatsTable)->up();
    }

    /**
     * assertTablesExist is a small sanity helper used by the smoke test.
     */
    protected function tablesExist(): bool
    {
        return Schema::hasTable('branislavbenko_football_players')
            && Schema::hasTable('branislavbenko_football_matches')
            && Schema::hasTable('branislavbenko_football_match_players')
            && Schema::hasTable('branislavbenko_football_player_stats');
    }
}
