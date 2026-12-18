<?php
session_start();
require_once __DIR__ . '/../autoload.php';

use Models\User;
use Models\statModel;
use Models\scoringModel;
use Models\DartsMatch;

$conn = new PDO("mysql:host=db;dbname=webdev", "student", "secret", [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$user = null;
$message = '';
$userStatModel = null;
$globalStatModel = null;
$scoringModel = null;
$globalScoringModel = null;

if (isset($_SESSION['userId'])) {
    $playerId = (int) $_SESSION['userId'];

    $query = $conn->prepare("SELECT * FROM myUsers WHERE userId = :id");
    $query->execute([':id' => $playerId]);
    $row = $query->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $user = User::fromRow($row);
        //load personal stat model
        $userStatModel = new statModel();
        $userStatModel->getThreeDartAvg($conn, $playerId);
        $userStatModel->getWins($conn, $playerId);
        $userStatModel->getDartsThrown($conn, $playerId);
        //load global user stat model 
        $globalStatModel = new statModel();
        $globalStatModel->getThreeDartAvg($conn, null);
        $globalStatModel->getWins($conn, null);
        $globalStatModel->getDartsThrown($conn, null);
        //load player scoring model 
        $query = $conn->prepare("SELECT *  FROM Scoring WHERE userId = :id");
        $query->execute([':id' => $playerId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        $scoringModel = scoringModel::fromRow($row);
        //load global scoringModel 
        $query = $conn->prepare("SELECT
    -1 AS userId,
    ROUND(AVG(subTon))      AS subTon,
    ROUND(AVG(tons))        AS tons,
    ROUND(AVG(oneEighties)) AS oneEighties,
    ROUND(AVG(totalDarts))  AS totalDarts
    FROM Scoring;");
        $query->execute();
        $row = $query->fetch(PDO::FETCH_ASSOC);
        $globalScoringModel =  scoringModel::fromRow($row);

        $matchTable = DartsMatch::getRecentMatches($conn, $playerId);
        // var_dump($matchTable);
        // var_dump($globalScoringModel);
        // var_dump($scoringModel);
    }
}

$action = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['action'] ?? '') : '';

if ($user && $action === 'edit') {
    $user->name      = trim($_POST['username'] ?? '');
    $user->dartsName = trim($_POST['dartsName'] ?? '');
    $user->email     = trim($_POST['email'] ?? '');
    $user->avatar    = trim($_POST['avatar'] ?? '');

    try {
        $user->edit($conn);
        $_SESSION['name'] = $user->name;
        $_SESSION['avatar'] = $user->avatar;
        $message = 'Profile updated.';
    } catch (PDOException $e) {
        error_log("Edit failed: " . $e->getMessage());
        $message = 'Could not update your profile.';
    }
}

if ($user && $action === 'delete') {
    try {
        if ($user->delete($conn)) {
            $_SESSION = [];
            session_destroy();
            header('Location: index.php');
            exit;
        }
    } catch (PDOException $e) {
        error_log("Delete failed: " . $e->getMessage());
        $message = 'Could not delete your profile.';
    }
}

require __DIR__ . '/../Views/profileView.php';
