<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class CreatePlayersTable extends Migration
{
    public function up()
    {
        Schema::create('branislavbenko_football_players', function ($table) {
            $table->increments('id');
            $table->string('full_name');
            $table->string('slug')->index()->unique();
            $table->string('position')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('branislavbenko_football_players');
    }
}
