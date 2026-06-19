<?php namespace BranislavBenko\Football\Components;

use Cms\Classes\ComponentBase;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Classes\PlayerRating;
use Db;

class PlayerDetail extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Player Detail',
            'description' => 'Detail hráča so sezónnymi štatistikami a históriou zápasov.'
        ];
    }

    public function defineProperties()
    {
        return [
            'idParam' => [
                'title' => 'URL parameter pre ID hráča',
                'default' => 'id',
                'type' => 'string',
            ],
        ];
    }

    public function onRun()
    {
        $playerId = (int) $this->param($this->property('idParam'));
        $player = Player::find($playerId);

        $this->page['player'] = $player;
        $playerMatches = $player ? $this->loadMatches($playerId) : [];

        $this->page['playerStats'] = $player ? $this->buildStats($playerId) : null;
        $this->page['playerMatches'] = $playerMatches;
        $this->page['playerAverageRating'] = $player ? $this->resolveAverageRating($playerId) : null;
        $chartMatches = $player ? $this->loadChartMatches($playerId) : [];
        $chartMaxGoals = $player ? $this->resolveMaxGoals($playerId) : 0;

        $this->page['playerChartMatches'] = $chartMatches;
        $this->page['playerChartMaxGoals'] = $chartMaxGoals;
        $this->page['playerChart'] = $this->buildSmoothChart($chartMatches, $chartMaxGoals);
        $this->page['playerRank'] = $player ? $this->resolveRank($playerId) : null;
    }

    protected function buildStats(int $playerId): array
    {
        $mp = 'branislavbenko_football_match_players';
        $m = 'branislavbenko_football_matches';
        $totalMatches = (int) Db::table($m)->count('id');

        $played = Db::table($mp . ' as mp')
            ->join($m . ' as m', 'm.id', '=', 'mp.match_id')
            ->where('mp.player_id', $playerId)
            ->whereIn('mp.team', ['red', 'yellow'])
            ->select(
                Db::raw('COUNT(DISTINCT mp.match_id) as matches_cnt'),
                Db::raw('COALESCE(SUM(mp.goals), 0) as goals_sum'),
                Db::raw("SUM(CASE WHEN mp.team='red' THEN 1 ELSE 0 END) as red_matches"),
                Db::raw("SUM(CASE WHEN mp.team='yellow' THEN 1 ELSE 0 END) as yellow_matches"),
                Db::raw("SUM(CASE WHEN m.score_red = m.score_yellow THEN 1 ELSE 0 END) as draws_cnt"),
                Db::raw("SUM(CASE WHEN (mp.team='red' AND m.score_red > m.score_yellow) OR (mp.team='yellow' AND m.score_yellow > m.score_red) THEN 1 ELSE 0 END) as wins_cnt"),
                Db::raw("SUM(CASE WHEN (mp.team='red' AND m.score_red < m.score_yellow) OR (mp.team='yellow' AND m.score_yellow < m.score_red) THEN 1 ELSE 0 END) as losses_cnt"),
                Db::raw("SUM(CASE WHEN mp.team='red' THEN m.score_red WHEN mp.team='yellow' THEN m.score_yellow ELSE 0 END) as goals_for"),
                Db::raw("SUM(CASE WHEN mp.team='red' THEN m.score_yellow WHEN mp.team='yellow' THEN m.score_red ELSE 0 END) as goals_against")
            )
            ->first();

        $matches = (int) ($played->matches_cnt ?? 0);
        $goals = (int) ($played->goals_sum ?? 0);
        $wins = (int) ($played->wins_cnt ?? 0);
        $losses = (int) ($played->losses_cnt ?? 0);
        $draws = (int) ($played->draws_cnt ?? 0);
        $goalsFor = (int) ($played->goals_for ?? 0);
        $goalsAgainst = (int) ($played->goals_against ?? 0);

        return [
            'matches' => $matches,
            'goals' => $goals,
            'wins' => $wins,
            'losses' => $losses,
            'draws' => $draws,
            'red_matches' => (int) ($played->red_matches ?? 0),
            'yellow_matches' => (int) ($played->yellow_matches ?? 0),
            'absence' => max($totalMatches - $matches, 0),
            'goals_for' => $goalsFor,
            'goals_against' => $goalsAgainst,
            'goal_diff' => $goalsFor - $goalsAgainst,
            'win_rate' => $matches > 0 ? round(($wins / $matches) * 100) : 0,
            'attendance' => $totalMatches > 0 ? round(($matches / $totalMatches) * 100) : 0,
            'goals_per_match' => $matches > 0 ? round($goals / $matches, 2) : 0,
        ];
    }

    protected function loadMatches(int $playerId): array
    {
        $mp = 'branislavbenko_football_match_players';

        return Db::table($mp . ' as mp')
            ->join('branislavbenko_football_matches as m', 'm.id', '=', 'mp.match_id')
            ->where('mp.player_id', $playerId)
            ->whereIn('mp.team', ['red', 'yellow'])
            ->select(
                'm.id',
                'm.date',
                'm.score_red',
                'm.score_yellow',
                'mp.team',
                'mp.goals',
                Db::raw("(SELECT COUNT(*) FROM {$mp} mp_red WHERE mp_red.match_id = mp.match_id AND mp_red.team = 'red') as red_players"),
                Db::raw("(SELECT COUNT(*) FROM {$mp} mp_yellow WHERE mp_yellow.match_id = mp.match_id AND mp_yellow.team = 'yellow') as yellow_players")
            )
            ->orderBy('m.date', 'desc')
            ->limit(12)
            ->get()
            ->map(function ($row) {
                $isRed = $row->team === 'red';
                $teamScore = $isRed ? (int) $row->score_red : (int) $row->score_yellow;
                $oppScore = $isRed ? (int) $row->score_yellow : (int) $row->score_red;
                $rating = PlayerRating::calculate(
                    $row->team,
                    (int) $row->goals,
                    (int) $row->score_red,
                    (int) $row->score_yellow,
                    (int) $row->red_players,
                    (int) $row->yellow_players
                );

                $result = 'D';
                if ($teamScore > $oppScore) {
                    $result = 'V';
                }
                elseif ($teamScore < $oppScore) {
                    $result = 'P';
                }

                return [
                    'id' => (int) $row->id,
                    'date' => $row->date,
                    'team' => $row->team,
                    'score' => $row->score_red . ':' . $row->score_yellow,
                    'result' => $result,
                    'goals' => (int) $row->goals,
                    'rating' => $rating,
                    'rating_class' => PlayerRating::classFor($rating),
                ];
            })
            ->toArray();
    }

    protected function resolveAverageRating(int $playerId): ?array
    {
        $mp = 'branislavbenko_football_match_players';

        $matches = Db::table($mp . ' as mp')
            ->join('branislavbenko_football_matches as m', 'm.id', '=', 'mp.match_id')
            ->where('mp.player_id', $playerId)
            ->whereIn('mp.team', ['red', 'yellow'])
            ->select(
                'mp.team',
                'mp.goals',
                'm.score_red',
                'm.score_yellow',
                Db::raw("(SELECT COUNT(*) FROM {$mp} mp_red WHERE mp_red.match_id = mp.match_id AND mp_red.team = 'red') as red_players"),
                Db::raw("(SELECT COUNT(*) FROM {$mp} mp_yellow WHERE mp_yellow.match_id = mp.match_id AND mp_yellow.team = 'yellow') as yellow_players")
            )
            ->get();

        if (!$matches->count()) {
            return null;
        }

        $ratings = $matches->map(function ($row) {
            return PlayerRating::calculate(
                $row->team,
                (int) $row->goals,
                (int) $row->score_red,
                (int) $row->score_yellow,
                (int) $row->red_players,
                (int) $row->yellow_players
            );
        })->toArray();

        $average = array_sum($ratings) / count($ratings);

        $average = round($average, 1);

        return [
            'value' => $average,
            'class' => PlayerRating::classFor($average),
        ];
    }

    protected function loadChartMatches(int $playerId): array
    {
        return Db::table('branislavbenko_football_match_players as mp')
            ->join('branislavbenko_football_matches as m', 'm.id', '=', 'mp.match_id')
            ->where('mp.player_id', $playerId)
            ->whereIn('mp.team', ['red', 'yellow'])
            ->select('m.id', 'm.date', 'mp.goals')
            ->orderBy('m.date', 'asc')
            ->orderBy('m.id', 'asc')
            ->get()
            ->values()
            ->map(function ($row, $index) {
                return [
                    'number' => $index + 1,
                    'id' => (int) $row->id,
                    'date' => $row->date,
                    'goals' => (int) $row->goals,
                ];
            })
            ->toArray();
    }

    protected function resolveMaxGoals(int $playerId): int
    {
        $maxGoals = (int) Db::table('branislavbenko_football_match_players')
            ->where('player_id', $playerId)
            ->whereIn('team', ['red', 'yellow'])
            ->max('goals');

        return max($maxGoals, 1);
    }

    protected function buildSmoothChart(array $matches, int $maxGoals): array
    {
        $count = count($matches);
        if ($count === 0) {
            return ['line' => '', 'area' => '', 'points' => []];
        }

        $width = 1000;
        $height = 260;
        $maxGoals = max($maxGoals, 1);
        $points = [];

        foreach ($matches as $index => $match) {
            $x = $count > 1 ? ($index / ($count - 1)) * $width : $width / 2;
            $y = $height - (((int) $match['goals'] / $maxGoals) * $height);
            $points[] = [
                'x' => round($x, 2),
                'y' => round($y, 2),
                'tooltip_x' => round(min(max($x - 58, 0), $width - 116), 2),
                'tooltip_y' => round(max($y - 46, 0), 2),
                'goals' => (int) $match['goals'],
                'number' => (int) $match['number'],
            ];
        }

        if ($count === 1) {
            $line = 'M 0 ' . $points[0]['y'] . ' C 250 ' . $points[0]['y'] . ', 750 ' . $points[0]['y'] . ', 1000 ' . $points[0]['y'];
        }
        else {
            $line = 'M ' . $points[0]['x'] . ' ' . $points[0]['y'];
            for ($i = 0; $i < $count - 1; $i++) {
                $current = $points[$i];
                $next = $points[$i + 1];
                $midX = ($current['x'] + $next['x']) / 2;
                $line .= ' C ' . round($midX, 2) . ' ' . $current['y'] . ', ' . round($midX, 2) . ' ' . $next['y'] . ', ' . $next['x'] . ' ' . $next['y'];
            }
        }

        $areaStartX = $count === 1 ? 0 : $points[0]['x'];
        $areaEndX = $count === 1 ? $width : $points[$count - 1]['x'];
        $area = $line . ' L ' . $areaEndX . ' ' . $height . ' L ' . $areaStartX . ' ' . $height . ' Z';

        return [
            'line' => $line,
            'area' => $area,
            'points' => $points,
        ];
    }

    protected function resolveRank(int $playerId): ?int
    {
        $rows = Db::table('branislavbenko_football_match_players as mp')
            ->join('branislavbenko_football_players as p', 'p.id', '=', 'mp.player_id')
            ->select('p.id', Db::raw('COALESCE(SUM(mp.goals), 0) as goals_total'))
            ->groupBy('p.id')
            ->orderByDesc('goals_total')
            ->orderBy('p.id')
            ->get();

        foreach ($rows as $index => $row) {
            if ((int) $row->id === $playerId) {
                return $index + 1;
            }
        }

        return null;
    }
}
