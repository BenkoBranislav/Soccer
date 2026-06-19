<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableCreateBranislavbenkoFootballMatches extends Migration
{
    public function up()
    {
        Schema::create('branislavbenko_football_matches', function($table)
        {
            $table->increments('id')->unsigned();
            $table->date('date')->nullable();
            $table->smallInteger('score_red')->nullable()->unsigned();
            $table->smallInteger('score_yellow')->nullable()->unsigned();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('branislavbenko_football_matches');
    }
}
