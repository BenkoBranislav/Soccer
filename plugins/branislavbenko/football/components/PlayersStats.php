<?php namespace BranislavBenko\Football\Components;

use Cms\Classes\ComponentBase;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Models\MatchModel;
use BranislavBenko\Football\Classes\PlayerRating;
use Db;
use ValidationException;
use Validator;

class PlayersStats extends ComponentBase
{
    public $rows = [];
    public $isAdmin = false;

    public function componentDetails()
    {
        return [
            'name' => 'Players Stats',
            'description' => 'Zoznam hráčov + štatistiky (zápasy, góly, výhry podľa tímu) + pridanie hráča'
        ];
    }

    public function onRun()
    {
        // admin režim: ?admin=1
        $this->isAdmin = (input('admin') == '1');

        $this->rows = $this->buildPlayersStats();

        $this->page['rows'] = $this->rows;
        $this->page['isAdmin'] = $this->isAdmin;
    }

    /**
     * AJAX: pridanie hráča (iba admin=1)
     */
    public function onAddPlayer()
    {
        if (input('admin') != '1') {
            throw new ValidationException(['admin' => 'Nemáš oprávnenie.']);
        }

        $data = post();

        $rules = [
            'full_name' => 'required|min:2|max:120',
        ];

        $validation = Validator::make($data, $rules);
        if ($validation->fails()) {
            throw new ValidationException($validation);
        }

        $fullName = trim($data['full_name']);

        // ak chceš zabrániť duplikátom podľa mena:
        // if (Player::where('full_name', $fullName)->exists()) {
        //     return ['status' => 'error', 'message' => 'Hráč s týmto menom už existuje.'];
        // }

        $player = Player::create([
            'full_name' => $fullName
        ]);

        return [
            'status' => 'ok',
            'player' => [
                'id' => $player->id,
                'name' => $player->full_name,
            ]
        ];
    }

    /**
     * Vygeneruje štatistiky z pivotu match_players + matches
     */
    protected function buildPlayersStats(): array
    {
        $mp = 'branislavbenko_football_match_players';
        $p  = 'branislavbenko_football_players';
        $m  = 'branislavbenko_football_matches';
        $totalMatches = (int) Db::table($m)->count('id');

        $allPlayers = Db::table($p)
            ->select('id', 'full_name')
            ->orderBy('full_name')
            ->get();

        // 1) agregácia per hráč + tím (len odohrané zápasy za red/yellow)
        $byTeam = Db::table($mp . ' as mp')
            ->select(
                'mp.player_id',
                'mp.team as team',
                Db::raw('COUNT(DISTINCT mp.match_id) as matches_cnt'),
                Db::raw('COALESCE(SUM(mp.goals),0) as goals_sum')
            )
            ->whereIn('mp.team', ['red', 'yellow'])
            ->groupBy('mp.player_id', 'mp.team')
            ->get();

        // 2) agregácia výhry/remízy per hráč (len odohrané zápasy)
        $winsByTeam = Db::table($mp . ' as mp')
            ->join($m . ' as m', 'm.id', '=', 'mp.match_id')
            ->select(
                'mp.player_id',
                Db::raw("SUM(CASE WHEN m.score_red = m.score_yellow THEN 1 ELSE 0 END) as draws_cnt"),
                Db::raw("SUM(CASE WHEN mp.team='red' AND m.score_red > m.score_yellow THEN 1 ELSE 0 END) as wins_red_cnt"),
                Db::raw("SUM(CASE WHEN mp.team='yellow' AND m.score_yellow > m.score_red THEN 1 ELSE 0 END) as wins_yellow_cnt")
            )
            ->whereIn('mp.team', ['red', 'yellow'])
            ->groupBy('mp.player_id')
            ->get();

        // 3) tímové góly za/proti (len odohrané zápasy)
        $goalsForAgainst = Db::table($mp . ' as mp')
            ->join($m . ' as m', 'm.id', '=', 'mp.match_id')
            ->select(
                'mp.player_id',
                Db::raw("SUM(CASE WHEN mp.team='red' THEN m.score_red WHEN mp.team='yellow' THEN m.score_yellow ELSE 0 END) as goals_for"),
                Db::raw("SUM(CASE WHEN mp.team='red' THEN m.score_yellow WHEN mp.team='yellow' THEN m.score_red ELSE 0 END) as goals_against")
            )
            ->whereIn('mp.team', ['red', 'yellow'])
            ->groupBy('mp.player_id')
            ->get();

        $players = []; // player_id => base row

        foreach ($allPlayers as $player) {
            $pid = (int) $player->id;
            $players[$pid] = [
                'id' => $pid,
                'name' => $player->full_name,
                'matches' => 0,
                'goals' => 0,
                'points' => 0,
                'by_team' => ['red' => 0, 'yellow' => 0, 'absence' => 0],
                'wins' => ['red' => 0, 'yellow' => 0, 'draw' => 0],
                'team_goals_for' => 0,
                'team_goals_against' => 0,
                'team_goal_diff' => 0,
                'rating_avg' => null,
                'rating_class' => '',
            ];
        }

        foreach ($byTeam as $row) {
            $pid = (int)$row->player_id;
            if (!isset($players[$pid])) continue;

            $players[$pid]['matches'] += (int)$row->matches_cnt;
            $players[$pid]['goals']   += (int)$row->goals_sum;
            $players[$pid]['by_team'][$row->team] += (int)$row->matches_cnt;
        }

        foreach ($winsByTeam as $row) {
            $pid = (int)$row->player_id;
            if (!isset($players[$pid])) continue;

            $players[$pid]['wins']['draw'] += (int)$row->draws_cnt;
            $players[$pid]['wins']['red']  += (int)$row->wins_red_cnt;
            $players[$pid]['wins']['yellow'] += (int)$row->wins_yellow_cnt;
        }

        foreach ($goalsForAgainst as $row) {
            $pid = (int)$row->player_id;
            if (!isset($players[$pid])) continue;

            $players[$pid]['team_goals_for'] = (int)$row->goals_for;
            $players[$pid]['team_goals_against'] = (int)$row->goals_against;
            $players[$pid]['team_goal_diff'] = (int)$row->goals_for - (int)$row->goals_against;
        }

        $ratings = Db::table($mp . ' as mp')
            ->join($m . ' as m', 'm.id', '=', 'mp.match_id')
            ->select(
                'mp.player_id',
                'mp.team',
                'mp.goals',
                'm.score_red',
                'm.score_yellow',
                Db::raw("(SELECT COUNT(*) FROM {$mp} mp_red WHERE mp_red.match_id = mp.match_id AND mp_red.team = 'red') as red_players"),
                Db::raw("(SELECT COUNT(*) FROM {$mp} mp_yellow WHERE mp_yellow.match_id = mp.match_id AND mp_yellow.team = 'yellow') as yellow_players")
            )
            ->whereIn('mp.team', ['red', 'yellow'])
            ->get();

        $ratingMap = [];
        foreach ($ratings as $row) {
            $pid = (int) $row->player_id;
            $ratingMap[$pid][] = PlayerRating::calculate(
                $row->team,
                (int) $row->goals,
                (int) $row->score_red,
                (int) $row->score_yellow,
                (int) $row->red_players,
                (int) $row->yellow_players
            );
        }

        // points = goals
        foreach ($players as $pid => $r) {
            $played = (int)$r['by_team']['red'] + (int)$r['by_team']['yellow'];
            $players[$pid]['matches'] = $played;
            $players[$pid]['by_team']['absence'] = max($totalMatches - $played, 0);
            $players[$pid]['points'] = (int)$r['goals'];
            if (!empty($ratingMap[$pid])) {
                $avg = round(array_sum($ratingMap[$pid]) / count($ratingMap[$pid]), 1);
                $players[$pid]['rating_avg'] = $avg;
                $players[$pid]['rating_class'] = PlayerRating::classFor($avg);
            }
        }

        // zoradenie: body desc, potom goals desc, potom matches desc, potom meno
        $rows = array_values($players);
        usort($rows, function($a, $b){
            if ($b['points'] !== $a['points']) return $b['points'] <=> $a['points'];
            if ($b['goals'] !== $a['goals']) return $b['goals'] <=> $a['goals'];
            if ($b['matches'] !== $a['matches']) return $b['matches'] <=> $a['matches'];
            return strcmp($a['name'], $b['name']);
        });

        return $rows;
    }
}
