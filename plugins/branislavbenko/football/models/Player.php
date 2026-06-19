<?php namespace BranislavBenko\Football\Models; 

use Model; 
use Illuminate\Support\Str; 


class Player extends Model { 
    

    protected $table = 'branislavbenko_football_players'; 
    
    protected $fillable = [ 'full_name', 'slug', 'position', ]; 
    public $rules = [ 'full_name' => 'required', ]; 
    public $slugs = [ 'slug' => [ 'source' => 'full_name', 'slugify' => [Str::class, 'slug'], ], ]; 
    
    public $hasMany = [ 'match_links' => [MatchPlayer::class, 'key' => 'player_id'], ]; 
    
    public $belongsToMany = [
        'matches' => [
            \BranislavBenko\Football\Models\MatchModel::class,
            'table'    => 'branislavbenko_football_match_players',
            'key'      => 'player_id',
            'otherKey' => 'match_id',
            'pivot'    => ['team', 'goals', 'assists', 'starter'],
        ],
    ];

    
    public $hasOne = [ 'stats' => [PlayerStat::class, 'key' => 'player_id'], 
    ]; 
    
    
}