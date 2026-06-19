<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateBranislavbenkoFootballPlayers extends Migration
{
    public function up()
    {
        Schema::table('branislavbenko_football_players', function($table)
        {
            $table->string('slug')->nullable();
        });
    }
    
    public function down()
    {
        Schema::table('branislavbenko_football_players', function($table)
        {
            $table->dropColumn('slug');
        });
    }
}
