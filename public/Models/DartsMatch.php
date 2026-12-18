<?php

namespace Models;

use PDO;
use InvalidArgumentException;

class DartsMatch
{
    public ?int $matchId = null;
    public ?int $homeId = null;
    public ?int $awayId = null;
    public int $homeLegs = 0;
    public int $awayLegs = 0;
    public ?int $winnerId = null;

    public function __construct(
        public User $home,
        public ?User $away = null,
        public int $type = 501
    ) {
        $this->homeId = $home->id;
        $this->awayId = $away?->id;
    }

    // writes the match as a card; the data- attributes are read by the page's JavaScript
    public function display(): void
    {
        $text = $this->home->name . ' vs ' . ($this->away?->name ?? 'bye');
        $class = 'match-card' . ($this->away === null ? ' is-bye' : '');

        echo '<div class="' . $class . '"'
            . ' data-home-id="' . $this->homeId . '"'
            . ' data-home-name="' . htmlspecialchars($this->home->name) . '"'
            . ' data-away-id="' . ($this->awayId ?? '') . '"'
            . ' data-away-name="' . htmlspecialchars($this->away?->name ?? '') . '"'
            . ' data-type="' . $this->type . '">'
            . htmlspecialchars($text)
            . '</div>';
    }
    public static function startMatch(PDO $conn, int $homeId, int $awayId, int $type = 501): int
    {
        if ($homeId === $awayId || $type < 2) {
            throw new InvalidArgumentException('Invalid match setup.');
        }

        $insert = $conn->prepare(
            'INSERT INTO matches (homeId, awayId, homeLegs, awayLegs, startScore, winnerId)
             VALUES (:homeId, :awayId, 0, 0, :startScore, NULL)'
        );
        $insert->execute([
            ':homeId'     => $homeId,
            ':awayId'     => $awayId,
            ':startScore' => $type,
        ]);

        return (int) $conn->lastInsertId();
    }

    // updates the started match with the final result and updates both players' stats
    public static function recordMatch(
        PDO $conn,
        int $matchId,
        int $homeId,
        int $awayId,
        int $homeLegs,
        int $awayLegs,
        int $winnerId,
        int $type = 501
    ): int {
        $winnerLegs = $winnerId === $homeId ? $homeLegs : $awayLegs;
        $loserLegs = $winnerId === $homeId ? $awayLegs : $homeLegs;

        if (
            $matchId < 1
            || $homeId === $awayId
            || !in_array($winnerId, [$homeId, $awayId], true)
            || $loserLegs < 0
            || $winnerLegs <= $loserLegs
            || $type < 2
        ) {
            throw new InvalidArgumentException('Invalid match result.');
        }

        $conn->beginTransaction();

        try {
            $updateMatch = $conn->prepare(
                'UPDATE matches
                 SET homeLegs = :homeLegs,
                     awayLegs = :awayLegs,
                     winnerId = :winnerId
                 WHERE matchId = :matchId'
            );
            $updateMatch->execute([
                ':homeLegs' => $homeLegs,
                ':awayLegs' => $awayLegs,
                ':winnerId' => $winnerId,
                ':matchId'  => $matchId,
            ]);

            $updateUsers = $conn->prepare(
                'UPDATE myUsers
                 SET total_games = total_games + 1,
                     wins = wins + (userId = :winnerId)
                 WHERE userId IN (:homeId, :awayId)'
            );
            $updateUsers->execute([
                ':winnerId' => $winnerId,
                ':homeId'   => $homeId,
                ':awayId'   => $awayId,
            ]);

            $conn->commit();
            return $matchId;
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }
    }
    /**
     * @return DartsMatch[]
     */
    public static function getRecentMatches(PDO $conn, int $userId): array
    {
        $query = $conn->prepare(
            "SELECT 
            m.matchId,
            m.homeId,
            m.awayId,
            m.startScore,
            m.bestOf,
            m.homeLegs,
            m.awayLegs,
            m.winnerId,
            h.name AS homeName,
            h.darts_name AS homeDartsName,
            h.email AS homeEmail,
            h.wins AS homeWins,
            h.total_games AS homeTotalGames,
            h.avatar AS homeAvatar,
            a.name AS awayName,
            a.darts_name AS awayDartsName,
            a.email AS awayEmail,
            a.wins AS awayWins,
            a.total_games AS awayTotalGames,
            a.avatar AS awayAvatar
        FROM matches m
        LEFT JOIN myUsers h ON m.homeId = h.userId
        LEFT JOIN myUsers a ON m.awayId = a.userId
        WHERE (m.homeId = :id OR m.awayId = :id)
          AND m.winnerId IS NOT NULL
        ORDER BY m.matchId DESC
        LIMIT 10"
        );

        $query->execute([':id' => $userId]);

        $matchTable = [];

        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            $homeUser = new User(
                id: (int) $row['homeId'],
                name: $row['homeName'] ?? 'Unknown',
                dartsName: $row['homeDartsName'] ?? '',
                email: $row['homeEmail'] ?? '',
                password: '',
                wins: (int) ($row['homeWins'] ?? 0),
                totalGames: (int) ($row['homeTotalGames'] ?? 0),
                avatar: (int) ($row['homeAvatar'] ?? 0)
            );

            $awayUser = null;
            if ($row['awayId'] !== null) {
                $awayUser = new User(
                    id: (int) $row['awayId'],
                    name: $row['awayName'] ?? 'Unknown',
                    dartsName: $row['awayDartsName'] ?? '',
                    email: $row['awayEmail'] ?? '',
                    password: '',
                    wins: (int) ($row['awayWins'] ?? 0),
                    totalGames: (int) ($row['awayTotalGames'] ?? 0),
                    avatar: (int) ($row['awayAvatar'] ?? 0)
                );
            }

            $match = new self(
                home: $homeUser,
                away: $awayUser,
                type: (int) $row['startScore']
            );

            $match->matchId  = (int) $row['matchId'];
            $match->homeLegs = (int) $row['homeLegs'];
            $match->awayLegs = (int) $row['awayLegs'];
            $match->winnerId = (int) $row['winnerId'];

            $matchTable[] = $match;
        }

        return $matchTable;
    }
}
