<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class CreateMatchesTable extends Migration
{
    public function up()
    {
        Schema::create('branislavbenko_football_matches', function ($table) {
            $table->increments('id');
            $table->date('match_date')->index();
            $table->unsignedSmallInteger('score_red')->default(0);
            $table->unsignedSmallInteger('score_yellow')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('branislavbenko_football_matches');
    }
}
