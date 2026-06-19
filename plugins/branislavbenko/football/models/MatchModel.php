<?php namespace BranislavBenko\Football\Models;

use Model;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Models\MatchPlayer;

class MatchModel extends Model
{
    protected $table = 'branislavbenko_football_matches';

    protected $fillable = [
        'date',
        'score_red',
        'score_yellow',
    ];

    protected $dates = ['match_date'];

    public $hasMany = [
        'match_links' => [MatchPlayer::class, 'key' => 'match_id'],
    ];

    public $belongsToMany = [
        'players' => [
            \BranislavBenko\Football\Models\Player::class,
            'table'    => 'branislavbenko_football_match_players',
            'key'      => 'match_id',
            'otherKey' => 'player_id',
            'pivot'    => ['team', 'goals', 'assists', 'starter'],
        ],
    ];

}