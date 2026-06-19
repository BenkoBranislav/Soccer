<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateBranislavbenkoFootballPlayerStats extends Migration
{
    public function up()
    {
        Schema::create('branislavbenko_football_player_stats', function($table)
        {
            $table->increments('id');
            $table->unsignedInteger('player_id')->unique();
            $table->unsignedInteger('matches_played')->default(0);
            $table->unsignedInteger('goals')->default(0);
            $table->unsignedInteger('assists')->default(0);
            $table->date('last_played_at')->nullable();
            $table->timestamps();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('branislavbenko_football_player_stats');
    }
}
