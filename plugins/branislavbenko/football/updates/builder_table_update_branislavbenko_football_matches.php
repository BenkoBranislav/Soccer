<?php namespace BranislavBenko\Football\Updates;

use Schema;
use October\Rain\Database\Updates\Migration;

class BuilderTableUpdateBranislavbenkoFootballMatches extends Migration
{
    public function up()
    {
        Schema::table('branislavbenko_football_matches', function($table)
        {
            $table->renameColumn('date', 'match_date');
        });
    }
    
    public function down()
    {
        Schema::table('branislavbenko_football_matches', function($table)
        {
            $table->renameColumn('match_date', 'date');
        });
    }
}
