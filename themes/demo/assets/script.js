// Jednoduchá logika: mobilné menu + priraďovanie hráčov do tímov (červený / žltý)
(function () {
    const header = document.querySelector('.score-header');
    const navTrigger = document.querySelector('.nav-trigger');
    const nav = document.querySelector('.score-nav');
    if (navTrigger && header && nav) {
        navTrigger.addEventListener('click', () => {
            header.classList.toggle('is-open');
        });
    }
})();

(function () {
    const poolEl = document.getElementById('playerPool');
    const redZone = document.querySelector('[data-team-list="red"]');
    const yellowZone = document.querySelector('[data-team-list="yellow"]');
    const addForm = document.getElementById('playerAddForm');
    const scoreRedInput = document.getElementById('score-red');
    const scoreYellowInput = document.getElementById('score-yellow');

    if (!poolEl || !redZone || !yellowZone) return;

    const state = {
        players: [
            { id: 'p1', name: 'Peter', role: 'Útočník', team: 'bench', goals: 0, assists: 0 },
            { id: 'p2', name: 'Miro', role: 'Obranca', team: 'bench', goals: 0, assists: 0 },
            { id: 'p3', name: 'Jano', role: 'Záložník', team: 'bench', goals: 0, assists: 0 },
            { id: 'p4', name: 'Fero', role: 'Brankár', team: 'bench', goals: 0, assists: 0 },
            { id: 'p5', name: 'Robo', role: 'Útočník', team: 'bench', goals: 0, assists: 0 },
            { id: 'p6', name: 'Kubo', role: 'Záložník', team: 'bench', goals: 0, assists: 0 }
        ],
        score: { red: 0, yellow: 0 }
    };

    const dropzones = document.querySelectorAll('.dropzone');

    function render() {
        renderList(poolEl, 'bench');
        renderList(redZone, 'red');
        renderList(yellowZone, 'yellow');
        scoreRedInput && (scoreRedInput.value = state.score.red);
        scoreYellowInput && (scoreYellowInput.value = state.score.yellow);
    }

    function renderList(container, team) {
        container.innerHTML = '';
        const frag = document.createDocumentFragment();
        state.players
            .filter((p) => p.team === team)
            .forEach((player) => frag.appendChild(buildTile(player)));
        container.appendChild(frag);
    }

    function buildTile(player) {
        const tile = document.createElement('article');
        tile.className = 'player-tile';
        tile.setAttribute('draggable', 'true');
        tile.dataset.playerId = player.id;
        tile.dataset.team = player.team;

        tile.innerHTML = `
            <div class="tile-top">
                <div>
                    <div class="player-name">${player.name}</div>
                    <div class="player-role">${player.role || 'Hráč'}</div>
                </div>
                <span class="badge ${badgeForTeam(player.team)}">${labelForTeam(player.team)}</span>
            </div>
            <div class="tile-stats">
                <span class="mini-chip">Góly: ${player.goals}</span>
                <span class="mini-chip">Asist.: ${player.assists}</span>
                <span class="stat-actions">
                    <button type="button" data-action="goal">+G</button>
                    <button type="button" data-action="assist">+A</button>
                </span>
            </div>
        `;

        tile.addEventListener('dragstart', (e) => {
            e.dataTransfer.setData('text/plain', player.id);
            tile.classList.add('shadow-pulse');
        });

        tile.addEventListener('dragend', () => {
            tile.classList.remove('shadow-pulse');
        });

        tile.addEventListener('click', () => {
            cycleTeam(player.id);
        });

        tile.querySelectorAll('button[data-action]').forEach((btn) => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const action = btn.dataset.action;
                if (action === 'goal') updateStat(player.id, 'goals');
                if (action === 'assist') updateStat(player.id, 'assists');
            });
        });

        return tile;
    }

    function labelForTeam(team) {
        if (team === 'red') return 'Červený';
        if (team === 'yellow') return 'Žltý';
        return 'Lavička';
    }

    function badgeForTeam(team) {
        if (team === 'red') return 'team-red';
        if (team === 'yellow') return 'team-yellow';
        return 'team-bench';
    }

    function cycleTeam(id) {
        const order = ['bench', 'red', 'yellow'];
        const player = state.players.find((p) => p.id === id);
        if (!player) return;
        const next = (order.indexOf(player.team) + 1) % order.length;
        player.team = order[next];
        render();
    }

    function setTeam(id, team) {
        const player = state.players.find((p) => p.id === id);
        if (!player) return;
        player.team = team;
        render();
    }

    function updateStat(id, field) {
        const player = state.players.find((p) => p.id === id);
        if (!player) return;
        player[field] = (player[field] || 0) + 1;
        // Recompute team score as sum of goals for quick feedback
        state.score.red = totalForTeam('red', 'goals');
        state.score.yellow = totalForTeam('yellow', 'goals');
        render();
    }

    function totalForTeam(team, field) {
        return state.players
            .filter((p) => p.team === team)
            .reduce((sum, p) => sum + (p[field] || 0), 0);
    }

    dropzones.forEach((zone) => {
        zone.addEventListener('dragover', (e) => e.preventDefault());
        zone.addEventListener('dragenter', (e) => {
            e.preventDefault();
            zone.classList.add('is-over');
        });
        zone.addEventListener('dragleave', () => {
            zone.classList.remove('is-over');
        });
        zone.addEventListener('drop', (e) => {
            e.preventDefault();
            const id = e.dataTransfer.getData('text/plain');
            const team = zone.dataset.team || 'bench';
            setTeam(id, team);
            zone.classList.remove('is-over');
        });
    });

    if (addForm) {
        addForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const nameInput = addForm.querySelector('[name="name"]');
            const roleInput = addForm.querySelector('[name="role"]');
            const name = (nameInput?.value || '').trim();
            const role = (roleInput?.value || '').trim();
            if (!name) return;
            const id = 'p-' + Math.random().toString(16).slice(2, 8);
            state.players.push({ id, name, role, team: 'bench', goals: 0, assists: 0 });
            nameInput.value = '';
            if (roleInput) roleInput.value = '';
            render();
        });
    }

    scoreRedInput?.addEventListener('input', (e) => {
        const value = parseInt(e.target.value, 10);
        state.score.red = Number.isNaN(value) ? 0 : value;
    });

    scoreYellowInput?.addEventListener('input', (e) => {
        const value = parseInt(e.target.value, 10);
        state.score.yellow = Number.isNaN(value) ? 0 : value;
    });

    render();
})();