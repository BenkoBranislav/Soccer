<?php namespace BranislavBenko\Football\Components;

use Cms\Classes\ComponentBase;
use BranislavBenko\Football\Models\MatchModel;
use BranislavBenko\Football\Models\Player;
use BranislavBenko\Football\Classes\PlayerRating;

class MatchEntry extends ComponentBase
{
    public $playersForJs = [];
    public $match = null;

    public function componentDetails()
    {
        return [
            'name' => 'Match Entry',
            'description' => 'Ukladanie zápasu a priradenie hráčov na červený/žltý tím.'
        ];
    }

    public function defineProperties()
    {
        return [
            'idParam' => [
                'title' => 'URL parameter pre ID zápasu',
                'default' => 'id',
                'type' => 'string',
            ],
        ];
    }

    public function onRun()
    {
        $matchId = $this->param($this->property('idParam'));
    
        $this->match = null;
        if ($matchId) {
            $this->match = MatchModel::with('players')->find($matchId);
        }
    
        $admin = input('admin'); // ?admin=1
        $isAdmin = ($admin == '1' || $admin === 1 || $admin === true);
    
        $this->page['isAdmin'] = $isAdmin;
        $this->page['match'] = $this->match;
    
        $this->playersForJs = $this->loadPlayersForJs($this->match);
        $this->page['playersJson'] = json_encode(
            $this->playersForJs,
            JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
        );
    }


    public function onSaveMatch()
    {
        if (input('admin') != '1') {
            return [
                'status' => 'error',
                'message' => 'Nemáš oprávnenie.'
            ];
        }

        $data = post();

        $playersPayload = $data['players'] ?? [];
        if (is_string($playersPayload)) {
            $playersPayload = json_decode($playersPayload, true) ?: [];
        }

        $matchId = $data['match_id'] ?? null;

        // ✅ update alebo create
        $match = null;
        if ($matchId) {
            $match = MatchModel::find($matchId);
        }

        if (!$match) {
            $match = new MatchModel();
        }

        $match->date        = $data['date'] ?? date('Y-m-d');
        $match->score_red   = (int) ($data['score_red'] ?? 0);
        $match->score_yellow= (int) ($data['score_yellow'] ?? 0);
        $match->save();

        $attach = [];
        foreach ($playersPayload as $p) {
            if (!isset($p['id'])) continue;

            $attach[$p['id']] = [
                'team'    => $p['team'] ?? 'bench',
                'goals'   => (int) ($p['goals'] ?? 0),
                'assists' => 0,
                'starter' => !empty($p['starter']),
            ];
        }

        // sync pivot (ak nič, tak odpoj všetkých)
        $match->players()->sync($attach);

        return [
            'status'   => 'ok',
            'match_id' => $match->id,
            'message'  => $matchId ? 'Zápas aktualizovaný' : 'Zápas uložený'
        ];
    }

    /**
     * Ak je $match null → všetci hráči bench s nulami.
     * Ak je $match → naplní team/goals/starter z pivotu, ostatní hráči ostanú bench.
     */
    protected function loadPlayersForJs($match = null): array
    {
        $allPlayers = Player::orderBy('full_name')->get();

        $pivotMap = [];
        if ($match && $match->players) {
            foreach ($match->players as $p) {
                $pivotMap[$p->id] = [
                    'team'    => $p->pivot->team ?? 'bench',
                    'goals'   => (int) ($p->pivot->goals ?? 0),
                    'assists' => 0,
                    'starter' => !empty($p->pivot->starter),
                ];
            }
        }

        $redPlayers = count(array_filter($pivotMap, function ($pivot) {
            return ($pivot['team'] ?? 'bench') === 'red';
        }));
        $yellowPlayers = count(array_filter($pivotMap, function ($pivot) {
            return ($pivot['team'] ?? 'bench') === 'yellow';
        }));

        return $allPlayers->map(function ($player) use ($pivotMap, $redPlayers, $yellowPlayers) {
            $pivot = $pivotMap[$player->id] ?? null;
            $team = $pivot['team'] ?? 'bench';
            $goals = (int) ($pivot['goals'] ?? 0);
            $rating = $this->match && in_array($team, ['red', 'yellow'], true)
                ? PlayerRating::calculate($team, $goals, (int) $this->match->score_red, (int) $this->match->score_yellow, $redPlayers, $yellowPlayers)
                : 0.0;

            return [
                'id'      => $player->id,
                'name'    => $player->full_name,
                'team'    => $team,
                'goals'   => $goals,
                'assists' => 0,
                'starter' => $pivot['starter'] ?? false,
                'rating' => $rating,
                'rating_class' => $rating > 0 ? PlayerRating::classFor($rating) : '',
            ];
        })->toArray();
    }

    public function onAddPlayer()
    {
        if (input('admin') != '1') {
            return [
                'status' => 'error',
                'message' => 'Nemáš oprávnenie.'
            ];
        }

        $data = post();
        $fullName = trim($data['full_name'] ?? '');

        if (!$fullName) {
            return [
                'status' => 'error',
                'message' => 'Meno hráča je povinné.'
            ];
        }

        $player = Player::create([
            'full_name' => $fullName,
        ]);

        return [
            'status' => 'ok',
            'player' => [
                'id'   => $player->id,
                'name' => $player->full_name,
            ],
        ];
    }
}
