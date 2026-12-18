//Global vars
const winLegs = 2;
const impossible_Score = [159, 162, 163, 165, 166, 168, 169];
const bogey_val = [159, 162, 165, 168];
const gameModal = document.getElementById('game-modal');
let currentCard = null;
let visits = []; 

async function post(data) {
    const response = await fetch('/Controllers/GameController.php', {
        method: 'POST',
        body: new URLSearchParams(data)
    });
    const result = await response.json();
    if (!response.ok || !result.success) {
        throw new Error('Request failed: ' + data.action);
    }
    return result;
}

const startScore = () => Number(currentCard.attr('data-type')) || 501;
const playerId = (side) => currentCard.attr(side === 0 ? 'data-home-id' : 'data-away-id');

// replay every visit to work out the current state, which makes undo easy
function getState() {
    const start = startScore();
    const remaining = [start, start];
    const legs = [0, 0];
    const legWinners = []; // side that won each finished leg
    let starter = 0;
    let turn = 0;
    const history = []; // every visit with who threw it

    visits.forEach(({ score }) => {
        const left = remaining[turn] - score;
        const bust = left < 0 || left === 1;
        history.push({ side: turn, score, bust, leg: legWinners.length + 1 });

        if (left === 0) {
            legs[turn]++;
            legWinners.push(turn);
            remaining.fill(start);
            starter = 1 - starter; 
            turn = starter;
            return;
        }
        if (left > 1) {
            remaining[turn] = left; 
        }
        else{
            //assume score is a bust;
        }
        turn = 1 - turn;
    });

    const winner = legs.indexOf(winLegs);
    return { remaining, legs, legWinners, turn, winner, history };
}

function render() {
    const { 
        remaining,
         legs, turn, winner, history } = getState();
    const names = [currentCard.attr('data-home-name'), currentCard.attr('data-away-name')];
    names.forEach((name, i) => {
        const panel = $('#gm-player-' + i);
        panel.toggleClass('border-blue-600 ring-2 ring-blue-600', i === (winner === -1 ? turn : winner));
        panel.find('.gm-name').text(name);
        panel.find('.gm-remaining').text(remaining[i]);
        panel.find('.gm-legs').text('Legs: ' + legs[i]);

        const thrown = history.filter((visit) => visit.side === i);
        const total = thrown.reduce((sum, visit) => sum + (visit.bust ? 0 : visit.score), 0);
        const key = i === 0 ? 'home' : 'away';
        $('#' + key + '-avg').text((thrown.length ? total / thrown.length : 0).toFixed(2));
        $('#' + key + '-prev').text(thrown.length ? thrown[thrown.length - 1].score : '-');
    });

    $('#visits-empty').toggleClass('d-none', history.length > 0);
    $('#visits-list').empty().append([...history].reverse().map((visit) =>
        $('<li class="flex justify-between py-1">').append(
            $('<span class="text-neutral-500">').text('Leg ' + visit.leg + ' · ' + names[visit.side]),
            $('<span class="font-semibold">').text(visit.bust ? visit.score + ' (bust)' : visit.score)
        )
    ));

    $('#game-modal-title').text(winner === -1 ? startScore() + ', best of 3' : names[winner] + ' wins!');
    $('#visit-form').toggleClass('d-none', winner !== -1);
    $('#save-game-result').toggleClass('d-none', winner === -1);
    $('#undo-visit').prop('disabled', visits.length === 0);
    $('#gm-error').addClass('d-none');
}

const showError = (text) => $('#gm-error-bar').text(text).removeClass('d-none');
async function run(task, errorText) {
    try {
        await task();
    } catch (error) {
        console.error(error);
        showError(errorText);
    }
}

$('#player-select')
    .select2({ placeholder: 'Select players', width: '100%' })
    .on('select2:select', function (e) {
        const { id, text } = e.params.data;
        $('<span class="rounded-full bg-neutral-200 px-3.5 py-1.5 text-sm">')
            .attr('data-id', id).text(text.trim()).appendTo('#players-card');
    })
    .on('select2:unselect', function (e) {
        $('#players-card [data-id="' + e.params.data.id + '"]').remove();
    });

$(document).on('click', '.match-card:not(.is-bye):not([data-winner-id])', function () {
    currentCard = $(this);
    visits = currentCard.data('visits') || [];
    currentCard.data('visits', visits);
    currentCard.data('legIds', currentCard.data('legIds') || []);
    $('#gm-visit').val('');
    render();
    gameModal.showModal();

    if (currentCard.data('matchId') === undefined) {
        const card = currentCard;
        run(async () => {
            const { matchId } = await post({
                action: 'start',
                homeId: playerId(0),
                awayId: playerId(1),
                type: startScore()
            });
            card.data('matchId', matchId);
        }, 'Could not start the match.');
    }
});

$('#visit-form').on('submit', function (event) {
    event.preventDefault();
    const rawScore = $('#gm-visit').val().trim();
    const score = Number(rawScore);
    const { remaining, legWinners, turn, winner } = getState();

    if (winner !== -1) return;
    if (rawScore === '' || !Number.isInteger(score) || score < 0 || score > 180 || impossible_Score.includes(score)) {
        showError('That score is not possible.');
        return;
    }
    if (score === remaining[turn] && (score > 170 || bogey_val.includes(score))) {
        showError('That cannot be checked out on a double.');
        return;
    }

    run(async () => {
        const card = currentCard;
        const matchId = card.data('matchId');
        if (matchId === undefined) {
            throw new Error('Match has not started yet.');
        }

        const legIds = card.data('legIds');
        const leg = legWinners.length; // 0 for the first leg
        const left = remaining[turn] - score;

        if (legIds[leg] === undefined) {
            const { legId } = await post({
                action: 'leg_start',
                matchId: matchId,
                legNumber: leg + 1
            });
            legIds[leg] = legId;
        }

        const { visitId } = await post({
            action: 'visit',
            legId: legIds[leg],
            playerId: playerId(turn),
            score: score,
            dartsThrown: 3, 
            dartsAtDouble: 0,
            isBust: left < 0 || left === 1 ? 1 : 0
        });

        visits.push({ score, visitId });
        $('#gm-visit').val('');
        render();
    }, 'Could not save that score.');
});

$('#undo-visit').on('click', () => {
    if (visits.length === 0) return;

    run(async () => {
        await post({ action: 'undo', visitId: visits[visits.length - 1].visitId });
        visits.pop();
        render();
    }, 'Could not undo.');
});

$('#cancel-game').on('click', () => gameModal.close());

$('#save-game-result').on('click', () => {
    run(async () => {
        const card = currentCard;
        const { legs, legWinners, winner } = getState();
        const side = winner === 0 ? 'home' : 'away';

        // leg winners are saved here, so undo never has to reverse them
        for (const [leg, legWinner] of legWinners.entries()) {
            await post({
                action: 'leg_end',
                legId: card.data('legIds')[leg],
                winnerId: playerId(legWinner)
            });
        }

        await post({
            action: 'record',
            matchId: card.data('matchId'),
            homeId: playerId(0),
            awayId: playerId(1),
            homeLegs: legs[0],
            awayLegs: legs[1],
            winnerId: playerId(winner),
            type: startScore()
        });

        card.attr('data-winner-id', playerId(winner));
        $('<p class="match-result mt-2 font-semibold text-green-700">')
            .text('Winner: ' + card.attr('data-' + side + '-name')).appendTo(card);
        gameModal.close();
    }, 'Could not save the result.');
});