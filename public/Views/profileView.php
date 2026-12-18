<?php
if (!isset($message)) {
    http_response_code(403);
    exit;
}

$title = 'Profile';

$userAvg = (float) ($userStatModel->threeDartAvg ?? 0);
$globalAvg = (float) ($globalStatModel->threeDartAvg ?? 0);
$userWins = (int) ($userStatModel->wins ?? 0);
$globalWins = (int) ($globalStatModel->wins ?? 0);
$userDarts = (int) ($userStatModel->dartsThrown ?? 0);
$globalDarts = (int) ($globalStatModel->dartsThrown ?? 0);

$avgDiff = ($userStatModel && $globalStatModel)
    ? round($userAvg - $globalAvg, 2)
    : 0.0;
$winsDiff = ($userStatModel && $globalStatModel)
    ? $userWins - $globalWins
    : 0;
$dartsDiff = ($userStatModel && $globalStatModel)
    ? $userDarts - $globalDarts
    : 0;

$formatSignedFloat = static fn(float $val): string => ($val > 0 ? '+' : '') . number_format($val, 2);
$formatSignedInt   = static fn(int $val): string => ($val > 0 ? '+' : '') . number_format($val);

ob_start(); ?>
<style>
    .profile-layout {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        width: 100%;
        max-width: 1120px;
        margin: 0 auto;
        align-items: stretch;
        box-sizing: border-box;
    }

    .profile-layout>section,
    .profile-layout>.right-column {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
    }

    .right-column {
        display: flex;
        flex-direction: column;
        gap: 20px;
    }

    .ring-and-blank-row {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        grid-template-rows: auto 1fr;
        flex: 1;
        gap: 20px;
        width: 100%;
    }

    .profile-layout .my-tile-no-rot {
        width: 100%;
        max-width: none;
        margin: 0;
        box-sizing: border-box;
    }

    .ring-tile {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 260px;
        padding: 24px 16px;
    }

    .blank-tile {
        min-height: 260px;
    }

    #stats-tile {
        grid-column: 1 / -1;
        align-items: stretch;
        min-height: 260px;
    }

    #ring-chart {
        position: relative;
        width: 220px;
        height: 220px;
        flex-shrink: 0;
        font-family: -apple-system, BlinkMacSystemFont, sans-serif;
    }

    #rings-svg {
        display: block;
        width: 220px;
        height: 220px;
        overflow: visible;
    }

    .ring-center-label {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .ring-center-title {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        color: #8e8e93;
    }

    .ring-center-value {
        font-size: 36px;
        font-weight: 700;
        color: #1c1c1e;
        line-height: 1.1;
    }

    @media (max-width: 820px) {

        .profile-layout,
        .ring-and-blank-row {
            grid-template-columns: 1fr;
        }
    }

    .stats-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 1rem;
    }

    .stats-table th,
    .stats-table td {
        padding: 0.65rem 0.5rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        text-align: left;
    }

    .diff-pos {
        font-weight: 600;
    }

    .diff-neg {
        opacity: 0.85;
    }
</style>

<!-- Load player and global attr -->
<input type="hidden" class="d-none" id="three-dart-avg-user" autocomplete="off" value="<?= htmlspecialchars((string) $userAvg) ?>">
<input type="hidden" class="d-none" id="three-dart-avg-global" autocomplete="off" value="<?= htmlspecialchars((string) $globalAvg) ?>">

<input type="hidden" class="d-none" id="wins-user" autocomplete="off" value="<?= htmlspecialchars((string) $userWins) ?>">
<input type="hidden" class="d-none" id="wins-global" autocomplete="off" value="<?= htmlspecialchars((string) $globalWins) ?>">

<input type="hidden" class="d-none" id="darts-thrown-user" autocomplete="off" value="<?= htmlspecialchars((string) $userDarts) ?>">
<input type="hidden" class="d-none" id="darts-thrown-global" autocomplete="off" value="<?= htmlspecialchars((string) $globalDarts) ?>">

<!-- Load player scoring model -->
<input type="hidden" id="subTon" autocomplete="off" value="<?= (int) ($scoringModel?->getSubTons() ?? 0) ?>">
<input type="hidden" id="tons" autocomplete="off" value="<?= (int) ($scoringModel?->getTons() ?? 0) ?>">
<input type="hidden" id="oneEighties" autocomplete="off" value="<?= (int) ($scoringModel?->get180() ?? 0) ?>">
<input type="hidden" id="dartsThrown" autocomplete="off" value="<?= (int) ($scoringModel?->getDartsThrown() ?? 0) ?>">

<!-- Load global scoring model for comparison -->
<input type="hidden" id="global-subTon" autocomplete="off" value="<?= (int) ($globalScoringModel?->getSubTons() ?? 0) ?>">
<input type="hidden" id="global-tons" autocomplete="off" value="<?= (int) ($globalScoringModel?->getTons() ?? 0) ?>">
<input type="hidden" id="global-oneEighties" autocomplete="off" value="<?= (int) ($globalScoringModel?->get180() ?? 0) ?>">
<input type="hidden" id="global-dartsThrown" autocomplete="off" value="<?= (int) ($globalScoringModel?->getDartsThrown() ?? 0) ?>">

<script id="match-data" type="application/json">
    <?= json_encode($matchTable ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
</script>
<div class="profile-layout">
    <section class="my-tile-no-rot" id="profile-tile">
        <?php if ($user) : ?>
            <img class="avatar-current" src="/avatars/avatar-<?= (int) $user->avatar ?>.svg" alt="Profile photo" width="96" height="96">

            <h1 class="tile-title">Welcome, <?= htmlspecialchars($user->name) ?></h1>
            <p class="tile-subtitle">
                Player ID: <?= htmlspecialchars((string) $user->id) ?> ·
                Win rate: <?= htmlspecialchars((string) $user->getWinRate()) ?>
            </p>

            <?php if ($message !== '') : ?>
                <p class="tile-subtitle"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>

            <form method="post">
                <input type="hidden" name="action" value="edit">

                <fieldset class="avatar-picker d-none" id="avatar-picker">
                    <legend class="my-label">Choose an avatar</legend>
                    <?php for ($i = 1; $i <= 20; $i++) : ?>
                        <label>
                            <input class="edit-field" type="radio" name="avatar" value="<?= $i ?>"
                                <?= (int) $user->avatar === $i ? 'checked' : '' ?> disabled>
                            <img src="/avatars/avatar-<?= $i ?>.svg" alt="Avatar <?= $i ?>" width="48" height="48">
                        </label>
                    <?php endfor; ?>
                </fieldset>

                <label class="my-label" for="username">Username</label>
                <input class="my-input edit-field" type="text" id="username" name="username" value="<?= htmlspecialchars($user->name) ?>" disabled>

                <label class="my-label" for="dartsName">Darts name</label>
                <input class="my-input edit-field" type="text" id="dartsName" name="dartsName" value="<?= htmlspecialchars($user->dartsName) ?>" disabled>

                <label class="my-label" for="email">Email</label>
                <input class="my-input edit-field" type="email" id="email" name="email" value="<?= htmlspecialchars($user->email) ?>" disabled>

                <button class="my-badge-b d-none" type="submit" id="save-btn">Save changes</button>
            </form>

            <button class="my-badge-b secondary" type="button" id="edit-btn">Edit profile</button>

            <form method="post" onsubmit="return confirm('Delete your account? This cannot be undone.');">
                <button class="my-badge-b danger" type="submit" name="action" value="delete">Delete account</button>
            </form>
        <?php else : ?>
            <p class="tile-subtitle">Not logged in.</p>
        <?php endif; ?>
    </section>

    <div class="right-column">
        <div class="ring-and-blank-row">
            <section class="my-tile-no-rot ring-tile" id="ring-tile">
                <div id="ring-chart">
                    <svg id="rings-svg" viewBox="0 0 220 220" width="220" height="220"></svg>
                    <div class="ring-center-label">
                        <span class="ring-center-title">AVG</span>
                        <span id="ring-center-value" class="ring-center-value"></span>
                    </div>
                </div>
                <div id="stat-ring-key" class="row-span-full">
                    <div class="stat-key-item">
                        <span class="red-dot"></span>
                        <span>Avg</span>
                    </div>
                    <div class="stat-key-item">
                        <span class="green-dot"></span>
                        <span>Wins</span>
                    </div>
                    <div class="stat-key-item">
                        <span class="blue-dot"></span>
                        <span>Scoring</span>
                    </div>
                </div>
            </section>

            <section class="my-tile-no-rot blank-tile" id="blank-tile">
                <div class="stat-bar-row">
                    <span>Scoring Profile</span>
                    <div class="stat-key-item flex justify-between">
                        <span>&lt;100</span>
                        <span id="subton-val">0</span>
                    </div>
                    <div class="stat-bar-track red-bar-tr">
                        <div class="stat-bar-fill red-bar" id="bar-sub-ton"></div>
                    </div>
                </div>

                <div class="stat-bar-row">
                    <div class="stat-key-item flex justify-between">
                        <span>100 +</span>
                        <span id="ton-val">0</span>
                    </div>
                    <div class="stat-bar-track green-bar-tr">
                        <div class="stat-bar-fill green-bar" id="bar-tons"></div>
                    </div>
                </div>

                <div class="stat-bar-row">
                    <div class="stat-key-item flex justify-between">
                        <span>180's</span>
                        <span id="oneEighties-val">0</span>
                    </div>
                    <div class="stat-bar-track blue-bar-tr">
                        <div class="stat-bar-fill blue-bar" id="bar-one-eighties"></div>
                    </div>
                </div>
                <div>total darts thrown: <span id="darts-thrown-span">0</span></div>
            </section>

            <section class="my-tile-no-rot" id="stats-tile">
                <div class="tile-title-sm">Recent matches</div>
                <table id="recent-matches-table"
                    class="display my-rounded-table"
                    style="width: 100%;"
                    data-current-user-id="<?= (int) ($user->id ?? 0) ?>"
                    data-matches="<?= htmlspecialchars(json_encode($matchTable ?? []), ENT_QUOTES, 'UTF-8') ?>">
                </table>
            </section>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();

ob_start(); ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="/Scripts/statRenderer.js"></script>
<script>
    document.getElementById('edit-btn')?.addEventListener('click', (event) => {
        document.querySelectorAll('.edit-field').forEach((field) => {
            field.disabled = false;
        });
        document.getElementById('save-btn')?.classList.remove('d-none');
        document.getElementById('avatar-picker')?.classList.remove('d-none');
        event.currentTarget.classList.add('d-none');
    });
</script>
<?php
$scripts = ob_get_clean();

require __DIR__ . '/Layout.php';
