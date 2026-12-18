<?php
if (!isset($users)) {
    http_response_code(403);
    exit;
}

$title = 'Start a Match';

ob_start(); ?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
<link rel="stylesheet" href="https://unicons.iconscout.com/release/v4.0.8/css/line.css">

<?php $head = ob_get_clean();

ob_start(); ?>
<div class="mx-auto my-10 grid max-w-5xl items-start gap-6 md:grid-cols-2">
    <section class="rounded-3xl bg-white px-8 py-10 text-center shadow-lg">
        <h1 class="text-3xl font-semibold tracking-tight">Start a match</h1>
        <p class="mt-3 mb-6 text-neutral-500">Pick your players and a format.</p>

        <?php if (!empty($error)): ?>
            <p class="mb-4 text-red-600"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="post">
            <label class="mb-1.5 ml-1 block text-left text-sm text-neutral-500" for="player-select">Players</label>
            <select id="player-select" name="players[]" class="my-responsive-input" multiple>
                <?php foreach ($users as $user): ?>
                    <option value="<?= htmlspecialchars((string) $user['userId']) ?>">
                        <?= htmlspecialchars($user['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <div id="players-card" class="mb-4 flex flex-wrap justify-center gap-1.5"></div>

            <label class="mb-1.5 ml-1 block text-left text-sm text-neutral-500" for="format-select">Format</label>
            <select class="mb-5 w-full rounded-full border border-neutral-300 px-4 py-3 my-responsive-input" id="format-select" name="format">
                <option value="knockout">Knockout</option>
                <option value="round-robin">Round Robin</option>
            </select>
            <select class="mb-5 w-full rounded-full border border-neutral-300 px-4 py-3 my-responsive-input" id="mode-select" name="mode">
                <option value="501">501</option>
                <option value="301">301</option>
            </select>
            <button class="w-full cursor-pointer rounded-full px-6 py-3 bg-blue-600 text-white hover:bg-blue-500 my-responsive-input" type="submit">Generate</button>
        </form>
    </section>

    <section class="rounded-3xl bg-white px-8 py-10 text-center shadow-lg" id="player-card">
        <?php if (empty($fixtures)): ?>
            <p class="text-neutral-500">No fixtures yet.</p>
        <?php endif; ?>

        <?php foreach ($fixtures as $match): ?>
            <?php $match->display(); ?>
        <?php endforeach; ?>
    </section>
</div>

<dialog id="game-modal" class="m-auto w-[min(440px,calc(100%-32px))] rounded-3xl bg-white p-6 text-center shadow-lg backdrop:bg-black/35 backdrop:backdrop-blur-lg" aria-labelledby="game-modal-title">
    <div class="mb-5 grid grid-cols-[2.5rem_1fr_2.5rem] items-center">
        <button class="flex h-10 w-10 cursor-pointer items-center justify-center rounded-full bg-neutral-100 text-xl hover:bg-neutral-200" type="button" id="cancel-game" aria-label="Close"><i class="uil uil-times"></i></button>
        <h2 class="text-2xl font-semibold tracking-tight" id="game-modal-title">501</h2>
    </div>

    <div class="mb-4 grid grid-cols-2 gap-3">
        <?php foreach (['Home', 'Away'] as $i => $side): $key = strtolower($side); ?>
            <div id="gm-player-<?= $i ?>" class="min-w-0 rounded-2xl border border-neutral-300 px-3 py-4">
                <p class="text-sm text-neutral-500"><?= $side ?> player</p>
                <p class="gm-name truncate font-semibold"></p>
                <p class="gm-remaining text-5xl font-semibold tracking-tight"></p>
                <p class="gm-legs mb-2 text-sm"></p>
                <p class="text-sm text-neutral-500">Avg <span id="<?= $key ?>-avg">0.00</span></p>
                <p class="text-sm text-neutral-500">Previous <span id="<?= $key ?>-prev">-</span></p>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="mb-4 h-32 overflow-y-auto rounded-2xl bg-neutral-100 px-4 py-2" id="visits-log">
        <div class="flex h-full flex-col items-center justify-center text-neutral-400" id="visits-empty">
            <i class="uil uil-times-circle text-3xl"></i>
            <span class="text-sm">No darts to record</span>
        </div>
        <ul class="text-sm" id="visits-list"></ul>
    </div>

    <form id="visit-form" class="mb-3 flex items-center gap-2">
        <input class="min-w-0 flex-1 rounded-full border border-neutral-300 px-4 py-2 text-center text-2xl" type="number" id="gm-visit" min="0" max="180" placeholder="Visit score" aria-label="Visit score" required>
        <button class="flex h-12 w-12 shrink-0 cursor-pointer items-center justify-center rounded-full bg-blue-600 text-2xl text-white hover:bg-blue-500" type="submit" aria-label="Enter score"><i class="uil uil-arrow-circle-right"></i></button>
    </form>

    <p class="mb-2.5 hidden text-red-600" id="gm-error"></p>

    <button class="mb-3 w-full cursor-pointer rounded-full bg-blue-600 px-6 py-3 text-white hover:bg-blue-500" type="button" id="save-game-result">Save result</button>
    <button class="w-full cursor-pointer rounded-full bg-neutral-200 px-6 py-3 hover:bg-neutral-300 disabled:cursor-default disabled:opacity-50" type="button" id="undo-visit"><i class="uil uil-arrow-circle-down"></i> Undo</button>
</dialog>
<?php $content = ob_get_clean();

ob_start(); ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="/Scripts/gameScript.js"></script>

<?php $scripts = ob_get_clean();

require __DIR__ . '/Layout.php';
