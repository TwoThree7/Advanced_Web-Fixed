<?php
session_start();
require_once __DIR__ . '/../autoload.php';

use Models\DartsMatch;
use Models\Knockout;
use Models\User;
use Models\Leg;
use Models\Visit;

$conn = new PDO('mysql:host=db;dbname=webdev;charset=utf8mb4', 'student', 'secret');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

function respond(bool $success, int $status = 200, array $data = []): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode(['success' => $success] + $data);
    exit;
}

// reads whole numbers (0 or more) from the POST data, or stops with a 422
function postInts(string ...$fields): array
{
    $values = [];
    foreach ($fields as $field) {
        $value = filter_input(INPUT_POST, $field, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        if ($value === null || $value === false) {
            respond(false, 422);
        }
        $values[$field] = $value;
    }
    return $values;
}

$query = $conn->query('SELECT * FROM myUsers ORDER BY name');
$users = [];
while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
    $users[$row['userId']] = $row;
}

// AJAX actions sent by gameScript.js
$action = $_POST['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action !== '') {
    if (!isset($_SESSION['name'])) {
        respond(false, 401);
    }

    try {
        switch ($action) {
            case 'start':
                $in = postInts('homeId', 'awayId', 'type');
                if (
                    !isset($users[$in['homeId']], $users[$in['awayId']])
                    || $in['homeId'] === $in['awayId'] || $in['type'] < 2
                ) {
                    respond(false, 422);
                }
                $matchId = DartsMatch::startMatch(
                    $conn,
                    $in['homeId'],
                    $in['awayId'],
                    $in['type']
                );
                respond(true, 200, ['matchId' => $matchId]);

            case 'leg_start':
                $in = postInts('matchId', 'legNumber');
                respond(true, 200, ['legId' => Leg::create($conn, $in['matchId'], $in['legNumber'])]);

            case 'visit':
                $in = postInts('legId', 'playerId', 'score', 'dartsThrown', 'dartsAtDouble', 'isBust');
                if (
                    $in['score'] > 180 || $in['dartsThrown'] < 1 || $in['dartsThrown'] > 3
                    || $in['dartsAtDouble'] > $in['dartsThrown'] || $in['isBust'] > 1
                ) {
                    respond(false, 422);
                }
                $visitId = Visit::create(
                    $conn,
                    $in['legId'],
                    $in['playerId'],
                    $in['score'],
                    $in['dartsThrown'],
                    $in['dartsAtDouble'],
                    (bool) $in['isBust']
                );
                respond(true, 200, ['visitId' => $visitId]);

            case 'undo':
                $in = postInts('visitId');
                Visit::delete($conn, $in['visitId']);
                respond(true);

            case 'leg_end':
                $in = postInts('legId', 'winnerId');
                Leg::setWinner($conn, $in['legId'], $in['winnerId']);
                respond(true);

            case 'record':
                $in = postInts('matchId', 'homeId', 'awayId', 'homeLegs', 'awayLegs', 'winnerId');
                $type = filter_input(INPUT_POST, 'type', FILTER_VALIDATE_INT) ?: 501;
                DartsMatch::recordMatch(
                    $conn,
                    $in['matchId'],
                    $in['homeId'],
                    $in['awayId'],
                    $in['homeLegs'],
                    $in['awayLegs'],
                    $in['winnerId'],
                    $type
                );
                respond(true);

            default:
                respond(false, 400);
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
        respond(false, 500);
    }
}
$fixtures = [];
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['format'] ?? 'knockout';
    $type = ($_POST['mode'] ?? '') === '501' ? 501 : 301;

    if ($mode !== 'knockout') {
        $error = 'TODO RR';
    } else {
        $knockout = new Knockout();
        foreach ((array) ($_POST['players'] ?? []) as $id) {
            if (isset($users[$id])) {
                $knockout->addPlayer(User::fromRow($users[$id]));
            }
        }

        try {
            $fixtures = $knockout->generateFixtures();
            foreach ($fixtures as $match) {
                $match->type = $type;
            }
        } catch (LogicException $e) {
            $error = $e->getMessage();
        }
    }
}

require __DIR__ . '/../Views/gameView.php';
