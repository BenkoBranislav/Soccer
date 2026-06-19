<?php namespace BranislavBenko\Football\Models;

use Model;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Models\MatchPlayer;

class Match extends Model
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
            Player::class,
            'table' => 'branislavbenko_football_match_players',
            'pivot' => ['team', 'goals', 'assists', 'starter'],
            'pivotTimestamps' => true,
        ],
    ];
}