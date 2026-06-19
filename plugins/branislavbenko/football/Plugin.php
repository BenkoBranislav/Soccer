<?php namespace BranislavBenko\Football;

use System\Classes\PluginBase;

class Plugin extends PluginBase
{
    public function pluginDetails()
    {
        return [
            'name' => 'Football',
            'description' => 'Ukladanie zápasov, hráčov a štatistík pre utorkové zápasy.',
            'author' => 'BranislavBenko',
            'icon' => 'icon-soccer-ball-o'
        ];
    }

    public function registerComponents()
    {
        return [
            \BranislavBenko\Football\Components\MatchEntry::class => 'matchEntry',
            \BranislavBenko\Football\Components\MatchesOverview::class => 'matchesOverview',
            \BranislavBenko\Football\Components\PlayersStats::class => 'playersStats',
            \BranislavBenko\Football\Components\PlayerDetail::class => 'playerDetail',
        ];
    }
}
