<?php

namespace Models;

use PDO;
use InvalidArgumentException;

class Visit
{
    public ?int $visitId = null;

    public function __construct(
        public int $legId,
        public int $playerId,
        public int $score,
        public int $dartsThrown = 3,
        public int $dartsAtDouble = 0,
        public bool $isBust = false
    ) {}

    // inserts one visit and returns its visitId
    public static function create(
        PDO $conn,
        int $legId,
        int $playerId,
        int $score,
        int $dartsThrown = 3,
        int $dartsAtDouble = 0,
        bool $isBust = false
    ): int {
        if ($legId < 1 || $playerId < 1 || $score < 0 || $score > 180) {
            return 0;
        }

        $insert = $conn->prepare(
            'INSERT INTO visits (legId, playerId, score, dartsThrown, dartsAtDouble, isBust)
             VALUES (:legId, :playerId, :score, :dartsThrown, :dartsAtDouble, :isBust)'
        );
        $insert->execute([
            ':legId'         => $legId,
            ':playerId'      => $playerId,
            ':score'         => $score,
            ':dartsThrown'   => $dartsThrown,
            ':dartsAtDouble' => $dartsAtDouble,
            ':isBust'        => $isBust ? 1 : 0,
        ]);

        return (int) $conn->lastInsertId();
    }

    //CRUD implementation for undo 
    public static function delete(PDO $conn, int $visitId): void
    {
        if ($visitId < 1) {
            //fix this 
        }

        $delete = $conn->prepare('DELETE FROM visits WHERE visitId = :visitId');
        $delete->execute([':visitId' => $visitId]);
    }
}
