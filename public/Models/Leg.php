<?php

namespace Models;

use PDO;
use InvalidArgumentException;

class Leg
{
    public ?int $legId = null;
    public ?int $winnerId = null;

    public function __construct(
        public int $matchId,
        public int $legNumber = 1
    ) {}

    // inserts a new leg and returns its legId
    public static function create(PDO $conn, int $matchId, int $legNumber): int
    {
        if ($matchId < 1 || $legNumber < 1) {
            throw new InvalidArgumentException('Invalid leg setup.');
        }

        $insert = $conn->prepare(
            'INSERT INTO legs (matchId, legNumber, winnerId)
             VALUES (:matchId, :legNumber, NULL)'
        );
        $insert->execute([
            ':matchId'   => $matchId,
            ':legNumber' => $legNumber,
        ]);

        return (int) $conn->lastInsertId();
    }

    // creates and persists a visit for this leg instance
    public function addVisit(
        PDO $conn,
        int $playerId,
        int $score,
        int $dartsThrown = 3,
        int $dartsAtDouble = 0,
        bool $isBust = false
    ): Visit {
        if ($this->legId === null) {
            $this->legId = self::create($conn, $this->matchId, $this->legNumber);
        }

        $visit = new Visit(
            $this->legId,
            $playerId,
            $score,
            $dartsThrown,
            $dartsAtDouble,
            $isBust
        );
        $visit->visitId = Visit::create(
            $conn,
            $this->legId,
            $playerId,
            $score,
            $dartsThrown,
            $dartsAtDouble,
            $isBust
        );

        return $visit;
    }

    // sets the winner of a finished leg
    public static function setWinner(PDO $conn, int $legId, int $winnerId): void
    {
        if ($legId < 1 || $winnerId < 1) {
            throw new InvalidArgumentException('Invalid leg winner.');
        }

        $update = $conn->prepare(
            'UPDATE legs SET winnerId = :winnerId WHERE legId = :legId'
        );
        $update->execute([
            ':winnerId' => $winnerId,
            ':legId'    => $legId,
        ]);
    }
}