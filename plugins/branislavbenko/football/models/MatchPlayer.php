<?php namespace BranislavBenko\Football\Models;

use Model;
use BranislavBenko\Football\Models\MatchModel;
use BranislavBenko\Football\Models\Player;

class MatchPlayer extends Model
{
    protected $table = 'branislavbenko_football_match_players';

    protected $fillable = [
        'match_id',
        'player_id',
        'team',
        'goals',
        'assists',
        'starter',
    ];

    public $belongsTo = [
        'match' => [MatchModel::class, 'key' => 'match_id'],
        'player' => [Player::class, 'key' => 'player_id'],
    ];
}
