<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateBranislavbenkoFootballMatchPlayers2 extends Migration
{
    public function up()
    {
        Schema::create('branislavbenko_football_match_players', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('match_id');
            $table->unsignedInteger('player_id');
            $table->string('team', 12)->index();
            $table->unsignedSmallInteger('goals')->default(0);
            $table->unsignedSmallInteger('assists')->default(0);
            $table->boolean('starter')->default(false);
            $table->timestamps();
    
            $table->index(['match_id', 'player_id']);
            $table->unique(['match_id', 'player_id']);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('branislavbenko_futbal_match_players');
    }
}
