<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateBranislavbenkoFootballPlayers extends Migration
{
    public function up()
    {
        Schema::create('branislavbenko_football_players', function($table)
        {
            $table->increments('id')->unsigned();
            $table->string('full_name')->nullable();
            $table->boolean('is_active')->nullable()->default(1);
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('branislavbenko_football_players');
    }
}
