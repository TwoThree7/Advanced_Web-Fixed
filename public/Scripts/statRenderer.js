var matchTable;
const rawJson = document.getElementById('match-data').textContent;
const matches = JSON.parse(rawJson);

//console.log(matches);
function readNumericInput(id) {
    const element = document.getElementById(id);
    if (!element) {
        return 0;
    }

    const parsed = parseFloat(element.value);
    return Number.isFinite(parsed) ? parsed : 0;
}

/**
 * Clamps a numeric value to a percentage range (0-100).
 *
 * @param {number} value
 * @returns {number}
 */
function clampPercentage(value) {
    return Math.max(0, Math.min(100, value));
}

/**
 * Updates the center label title and value inside the ring chart.
 *
 * @param {string} title
 * @param {string|number} [value]
 * @param {string} [centerLabelId='ring-center-value']
 */
function displayStatText(title, value, centerLabelId = 'ring-center-value') {
    const titleEl = document.querySelector('.ring-center-title');
    if (titleEl && title !== undefined) {
        titleEl.textContent = String(title);
    }

    const valueEl = document.getElementById(centerLabelId);
    if (valueEl && value !== undefined) {
        valueEl.textContent = String(value);
    }
}

/**
 * Renders concentric rounded-cap progress rings inside an SVG element.
 *
 * @param {string} svgId - ID of the target <svg> element.
 * @param {Array<{ value: number, color: string, trackColor: string, title?: string, displayValue?: string|number }>} rings - Ordered outer to inner.
 * @param {string|number} [centerValue] - Default value displayed in the center label.
 * @param {string} [centerLabelId='ring-center-value'] - ID of the center label element.
 */
function renderConcentricRings(svgId, rings, centerValue, centerLabelId = 'ring-center-value') {
    const svg = document.getElementById(svgId);
    if (!svg) {
        return;
    }

    const svgNamespace = 'http://www.w3.org/2000/svg';
    const size = 220;
    const center = size / 2;
    const strokeWidth = 18;
    const gap = 5;

    svg.innerHTML = '';

    rings.forEach((ring, index) => {
        const radius = center - strokeWidth / 2 - index * (strokeWidth + gap);
        const circumference = 2 * Math.PI * radius;
        const clampedPct = clampPercentage(Number(ring.value) || 0);
        const targetOffset = circumference * (1 - clampedPct / 100);

        // Background track ring
        const track = document.createElementNS(svgNamespace, 'circle');
        track.setAttribute('cx', String(center));
        track.setAttribute('cy', String(center));
        track.setAttribute('r', String(radius));
        track.setAttribute('fill', 'none');
        track.setAttribute('stroke', ring.trackColor);
        track.setAttribute('stroke-width', String(strokeWidth));

        // Wrapper group handles hover and events
        const group = document.createElementNS(svgNamespace, 'g');
        group.setAttribute('class', 'my-stat-ring');
        group.setAttribute('id', `my-ring-${(ring.title || index).toString().toLowerCase()}`);

        group.addEventListener('mouseenter', () => {
            displayStatText(ring.title, ring.displayValue ?? centerValue, centerLabelId);
        });

        group.addEventListener('mouseleave', () => {
            displayStatText('AVG', centerValue, centerLabelId);
        });

        // Progress arc
        const progress = document.createElementNS(svgNamespace, 'circle');
        progress.setAttribute('cx', String(center));
        progress.setAttribute('cy', String(center));
        progress.setAttribute('r', String(radius));
        progress.setAttribute('fill', 'none');
        progress.setAttribute('stroke', ring.color);
        progress.setAttribute('stroke-width', String(strokeWidth));
        progress.setAttribute('stroke-linecap', 'round');
        progress.setAttribute('stroke-dasharray', String(circumference));
        progress.setAttribute('stroke-dashoffset', String(targetOffset));
        progress.setAttribute('transform', `rotate(-90 ${center} ${center})`);

        group.appendChild(progress);
        svg.appendChild(track);
        svg.appendChild(group);
    });

    if (centerValue !== undefined) {
        displayStatText('AVG', centerValue, centerLabelId);
    }
}

/**
 * Collects player and global stat inputs and renders the profile stat rings.
 */
function initProfileStatRings() {
    if (!document.getElementById('rings-svg')) {
        return;
    }

    const stats = {
        playerAvg: readNumericInput('three-dart-avg-user'),
        globalAvg: readNumericInput('three-dart-avg-global'),
        playerWins: readNumericInput('wins-user'),
        globalWins: readNumericInput('wins-global'),
        playerDartsThrown: readNumericInput('darts-thrown-user'),
        globalDartsThrown: readNumericInput('darts-thrown-global'),
    };
    const avgPct = clampPercentage(stats.playerAvg);
    const winsPct = stats.globalWins > 0
        ? clampPercentage((stats.playerWins / stats.globalWins) * 100)
        : clampPercentage(stats.playerWins * 5);
    const dartsPct = stats.globalDartsThrown > 0
        ? clampPercentage((stats.playerDartsThrown / stats.globalDartsThrown) * 100)
        : clampPercentage(stats.playerDartsThrown / 50);

    renderConcentricRings(
        'rings-svg',
        [
            {
                value: avgPct,
                color: '#ff3b30',
                trackColor: 'rgba(255, 59, 48, 0.14)',
                title: 'AVG',
                displayValue: stats.playerAvg.toFixed(1),
            },
            {
                value: winsPct,
                color: '#34c759',
                trackColor: 'rgba(52, 199, 89, 0.16)',
                title: 'WIN',
                displayValue: stats.playerWins,
            },
            {
                value: dartsPct,
                color: '#007aff',
                trackColor: 'rgba(0, 122, 255, 0.15)',
                title: 'SCR',
                displayValue: stats.playerDartsThrown,
            },
        ],
        stats.playerAvg.toFixed(1)
    );
    loadProfileBars();
    buildMatchTable();
}

function barPercent(value, average) {
    if (average <= 0) return value > 0 ? 100 : 0;
    return Math.min(100, Math.max(0, (value / (average * 2)) * 100));
}

const PROFILE_BARS = {
    'bar-sub-ton': 'subTon',
    'bar-tons': 'tons',
    'bar-one-eighties': 'oneEighties',
};

function loadProfileBars() {
    Object.entries(PROFILE_BARS).forEach(([barId, stat]) => {
        const bar = document.getElementById(barId);
        if (!bar) return;

        const player = readNumericInput(stat);
        const average = readNumericInput('global-' + stat);
        bar.style.width = barPercent(player, average) + '%';
    });

    let dartsThrownLabel = document.getElementById('darts-thrown-span');
    dartsThrownLabel.textContent = readNumericInput('dartsThrown');

   let subtonVal = document.getElementById('subton-val');
    subtonVal.textContent = readNumericInput('subTon');

    let tonVal = document.getElementById('ton-val');
    tonVal.textContent = readNumericInput('tons');

      let oneEightiesVal = document.getElementById('oneEighties-val');
    oneEightiesVal.textContent = readNumericInput('oneEighties');
    

    
}
function buildMatchTable() {
    const tableEl = document.getElementById('recent-matches-table');
    if (!tableEl) return;
    const currentUserId = Number(tableEl.dataset.currentUserId);
    const matches = JSON.parse(tableEl.dataset.matches || '[]');
    if ($.fn.DataTable.isDataTable(tableEl)) {
        $(tableEl).DataTable().destroy();
        tableEl.innerHTML = '';
    }

    $(tableEl).DataTable({
        data: matches,
        ordering: false,      
        pageLength: 5,
        lengthChange: false,
        searching: false,    
        language: {
            emptyTable: 'No completed matches yet.'
        },
        columns: [
            {
                title: 'Opponent',
                data: null,
                render: function (data, type, match) {
                    const isHome = match.home.id === currentUserId;
                    const opponent = isHome ? match.away : match.home;
                    return opponent ? opponent.name : 'Bye';
                }
            },
            {
                title: 'Format',
                data: 'type'
            },
            {
                title: 'Score',
                data: null,
                render: function (data, type, match) {
                    const isHome = match.home.id === currentUserId;
                    const userLegs = isHome ? match.homeLegs : match.awayLegs;
                    const oppLegs = isHome ? match.awayLegs : match.homeLegs;
                    return `${userLegs} - ${oppLegs}`;
                }
            },
            {
                title: 'Result',
                data: null,
                render: function (data, type, match) {
                    const won = match.winnerId === currentUserId;
                    return won
                        ? '<span class="badge-win">Win</span>'
                        : '<span class="badge-loss">Loss</span>';
                }
            }
        ]
    });
}
document.addEventListener('DOMContentLoaded', initProfileStatRings);