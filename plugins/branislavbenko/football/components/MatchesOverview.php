<?php namespace BranislavBenko\Football\Components;

use Cms\Classes\ComponentBase;
use BranislavBenko\Football\Models\MatchModel;
use Db;

class MatchesOverview extends ComponentBase
{
    public $matches = [];
    public $stats = [];

    public function componentDetails()
    {
        return [
            'name' => 'Matches Overview',
            'description' => 'Prehľad zápasov + výhry tímov + top strelci'
        ];
    }

    public function onRun()
    {
        $this->matches = $this->loadMatches();
        $this->stats   = $this->buildStats($this->matches);

        $this->page['matches'] = $this->matches;
        $this->page['stats']   = $this->stats;
    }

    protected function loadMatches(): array
    {
        return MatchModel::query()
            ->select(['id', 'date', 'score_red', 'score_yellow'])
            ->orderBy('date', 'desc')
            ->get()
            ->map(function ($m) {
                $winner =
                    $m->score_red > $m->score_yellow ? 'red' :
                    ($m->score_yellow > $m->score_red ? 'yellow' : 'draw');

                return [
                    'id' => $m->id,
                    'date' => $m->date, // ak používaš match_date, daj $m->match_date
                    'score_red' => (int) $m->score_red,
                    'score_yellow' => (int) $m->score_yellow,
                    'winner' => $winner,
                ];
            })
            ->toArray();
    }

    protected function buildStats(array $matches): array
    {
        $wins = ['red' => 0, 'yellow' => 0, 'draws' => 0];

        foreach ($matches as $m) {
            if ($m['winner'] === 'red') $wins['red']++;
            elseif ($m['winner'] === 'yellow') $wins['yellow']++;
            else $wins['draws']++;
        }

        $topScorers = Db::table('branislavbenko_football_match_players as mp')
            ->join('branislavbenko_football_players as p', 'p.id', '=', 'mp.player_id')
            ->select(
                'p.id',
                'p.full_name',
                Db::raw('COALESCE(SUM(mp.goals), 0) as goals_total')
            )
            ->groupBy('p.id', 'p.full_name')
            ->orderByDesc('goals_total')
            ->orderBy('p.full_name')
            ->limit(5)
            ->get()
            ->map(function ($row) {
                return [
                    'id' => $row->id,
                    'name' => $row->full_name,
                    'goals' => (int) $row->goals_total,
                    'points' => (int) $row->goals_total,
                ];
            })
            ->toArray();

        return [
            'wins' => $wins,
            'points' => [
                'red' => $wins['red'],
                'yellow' => $wins['yellow'],
            ],
            'top_scorers' => $topScorers,
            'matches_count' => count($matches),
        ];
    }
}
