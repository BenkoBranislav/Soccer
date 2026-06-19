<?php namespace BranislavBenko\Football\Models;

use Model;
use BranislavBenko\Football\Models\Player;

class PlayerStat extends Model
{
    protected $table = 'branislavbenko_football_player_stats';

    protected $fillable = [
        'player_id',
        'matches_played',
        'goals',
        'assists',
        'last_played_at',
    ];

    protected $dates = ['last_played_at'];

    public $belongsTo = [
        'player' => [Player::class, 'key' => 'player_id'],
    ];
}
