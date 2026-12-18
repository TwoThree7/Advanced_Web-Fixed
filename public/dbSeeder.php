<?php
// public/dbSeeder.php
$conn = new PDO('mysql:host=db;dbname=webdev;charset=utf8mb4', 'student', 'secret');
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Run TRUNCATE outside of the transaction because DDL auto-commits in MySQL
$conn->exec('SET FOREIGN_KEY_CHECKS = 0');
$conn->exec('TRUNCATE TABLE visits');
$conn->exec('TRUNCATE TABLE legs');
$conn->exec('TRUNCATE TABLE matches');
$conn->exec('SET FOREIGN_KEY_CHECKS = 1');

$conn->beginTransaction();

try {
    $insertMatch = $conn->prepare(
        'INSERT INTO matches (homeId, awayId, homeLegs, awayLegs, startScore, winnerId)
         VALUES (:homeId, :awayId, :homeLegs, :awayLegs, :startScore, :winnerId)'
    );

    $insertLeg = $conn->prepare(
        'INSERT INTO legs (matchId, legNumber, winnerId)
         VALUES (:matchId, :legNumber, :winnerId)'
    );

    $insertVisit = $conn->prepare(
        'INSERT INTO visits (legId, playerId, score, dartsThrown, dartsAtDouble, isBust)
         VALUES (:legId, :playerId, :score, :dartsThrown, :dartsAtDouble, :isBust)'
    );

    /**
     * Player IDs from myUsers:
     * 7  = qwerty
     * 8  = qwerty2
     * 9  = qwerty3
     * 11 = qwerty4
     * 14 = myTest1 ("the tester")
     *
     * Visit tuple format: [playerId, score, dartsThrown, dartsAtDouble, isBust]
     */
    $matchesData = [
        // MATCH 1: qwerty (7) vs qwerty2 (8) | 501 | 2 - 1 (Winner: 7)
        [
            'homeId' => 7, 'awayId' => 8, 'homeLegs' => 2, 'awayLegs' => 1, 'startScore' => 501, 'winnerId' => 7,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 7,
                    'visits' => [
                        [7, 100, 3, 0, 0], [8, 85,  3, 0, 0],
                        [7, 180, 3, 0, 0], [8, 100, 3, 0, 0],
                        [7, 81,  3, 0, 0], [8, 140, 3, 0, 0],
                        [7, 40,  3, 0, 0], [8, 96,  3, 0, 0],
                        [7, 100, 2, 1, 0], // Checkout 100
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 8,
                    'visits' => [
                        [8, 140, 3, 0, 0], [7, 100, 3, 0, 0],
                        [8, 100, 3, 0, 0], [7, 140, 3, 0, 0],
                        [8, 95,  3, 0, 0], [7, 140, 3, 0, 0],
                        [8, 82,  3, 0, 0], [7, 130, 3, 1, 1], // Bust on 121
                        [8, 84,  2, 1, 0], // Checkout 84
                    ],
                ],
                [
                    'legNumber' => 3, 'winnerId' => 7,
                    'visits' => [
                        [7, 140, 3, 0, 0], [8, 100, 3, 0, 0],
                        [7, 100, 3, 0, 0], [8, 125, 3, 0, 0],
                        [7, 141, 3, 0, 0], [8, 140, 3, 0, 0],
                        [7, 120, 3, 1, 0], // Checkout 120
                    ],
                ],
            ],
        ],

        // MATCH 2: qwerty4 (11) vs myTest1 (14) | 501 | 2 - 0 (Winner: 11)
        [
            'homeId' => 11, 'awayId' => 14, 'homeLegs' => 2, 'awayLegs' => 0, 'startScore' => 501, 'winnerId' => 11,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 11,
                    'visits' => [
                        [11, 125, 3, 0, 0], [14, 60,  3, 0, 0],
                        [11, 100, 3, 0, 0], [14, 85,  3, 0, 0],
                        [11, 140, 3, 0, 0], [14, 100, 3, 0, 0],
                        [11, 96,  3, 0, 0], [14, 95,  3, 0, 0],
                        [11, 40,  1, 1, 0], // Checkout 40
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 11,
                    'visits' => [
                        [14, 180, 3, 0, 0], [11, 100, 3, 0, 0],
                        [14, 100, 3, 0, 0], [11, 140, 3, 0, 0],
                        [14, 121, 3, 0, 0], [11, 135, 3, 0, 0],
                        [14, 60,  3, 2, 0], [11, 94,  3, 1, 0],
                        [14, 20,  3, 3, 0], [11, 32,  2, 2, 0], // Checkout 32
                    ],
                ],
            ],
        ],

        // MATCH 3: qwerty3 (9) vs myTest1 (14) | 301 | 1 - 2 (Winner: 14)
        [
            'homeId' => 9, 'awayId' => 14, 'homeLegs' => 1, 'awayLegs' => 2, 'startScore' => 301, 'winnerId' => 14,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 9,
                    'visits' => [
                        [9, 100, 3, 0, 0], [14, 85, 3, 0, 0],
                        [9, 140, 3, 0, 0], [14, 96, 3, 0, 0],
                        [9, 61,  2, 1, 0], // Checkout 61
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 14,
                    'visits' => [
                        [14, 140, 3, 0, 0], [9, 60,  3, 0, 0],
                        [14, 91,  3, 0, 0], [9, 100, 3, 0, 0],
                        [14, 70,  2, 1, 0], // Checkout 70
                    ],
                ],
                [
                    'legNumber' => 3, 'winnerId' => 14,
                    'visits' => [
                        [9, 125, 3, 0, 0], [14, 100, 3, 0, 0],
                        [9, 136, 3, 0, 0], [14, 121, 3, 0, 0],
                        [9, 50,  3, 1, 1], // Bust on 40
                        [14, 80, 2, 1, 0], // Checkout 80
                    ],
                ],
            ],
        ],

        // MATCH 4: qwerty2 (8) vs qwerty4 (11) | 501 | 0 - 2 (Winner: 11)
        [
            'homeId' => 8, 'awayId' => 11, 'homeLegs' => 0, 'awayLegs' => 2, 'startScore' => 501, 'winnerId' => 11,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 11,
                    'visits' => [
                        [8, 81,  3, 0, 0], [11, 180, 3, 0, 0],
                        [8, 100, 3, 0, 0], [11, 140, 3, 0, 0],
                        [8, 95,  3, 0, 0], [11, 125, 3, 0, 0],
                        [8, 100, 3, 0, 0], [11, 56,  2, 1, 0], // Checkout 56
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 11,
                    'visits' => [
                        [11, 100, 3, 0, 0], [8, 140, 3, 0, 0],
                        [11, 140, 3, 0, 0], [8, 100, 3, 0, 0],
                        [11, 140, 3, 0, 0], [8, 121, 3, 0, 0],
                        [11, 85,  3, 0, 0], [8, 100, 3, 2, 0],
                        [11, 36,  1, 1, 0], // Checkout 36
                    ],
                ],
            ],
        ],

        // MATCH 5: qwerty (7) vs qwerty3 (9) | 501 | 2 - 0 (Winner: 7, includes 156 checkout)
        [
            'homeId' => 7, 'awayId' => 9, 'homeLegs' => 2, 'awayLegs' => 0, 'startScore' => 501, 'winnerId' => 7,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 7,
                    'visits' => [
                        [7, 140, 3, 0, 0], [9, 60,  3, 0, 0],
                        [7, 100, 3, 0, 0], [9, 85,  3, 0, 0],
                        [7, 105, 3, 0, 0], [9, 100, 3, 0, 0],
                        [7, 156, 3, 1, 0], // Big Checkout 156 (T20, T20, D18)
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 7,
                    'visits' => [
                        [9, 100, 3, 0, 0], [7, 180, 3, 0, 0],
                        [9, 81,  3, 0, 0], [7, 140, 3, 0, 0],
                        [9, 95,  3, 0, 0], [7, 100, 3, 0, 0],
                        [9, 125, 3, 0, 0], [7, 81,  2, 1, 0], // Checkout 81
                    ],
                ],
            ],
        ],

        // MATCH 6: qwerty2 (8) vs myTest1 (14) | 501 | 2 - 1 (Winner: 8)
        [
            'homeId' => 8, 'awayId' => 14, 'homeLegs' => 2, 'awayLegs' => 1, 'startScore' => 501, 'winnerId' => 8,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 14,
                    'visits' => [
                        [8, 60,  3, 0, 0], [14, 140, 3, 0, 0],
                        [8, 100, 3, 0, 0], [14, 100, 3, 0, 0],
                        [8, 85,  3, 0, 0], [14, 141, 3, 0, 0],
                        [8, 120, 3, 0, 0], [14, 120, 3, 1, 0], // Checkout 120
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 8,
                    'visits' => [
                        [14, 85,  3, 0, 0], [8, 180, 3, 0, 0],
                        [14, 100, 3, 0, 0], [8, 140, 3, 0, 0],
                        [14, 96,  3, 0, 0], [8, 100, 3, 0, 0],
                        [14, 110, 3, 0, 0], [8, 81,  2, 1, 0], // Checkout 81
                    ],
                ],
                [
                    'legNumber' => 3, 'winnerId' => 8,
                    'visits' => [
                        [8, 125, 3, 0, 0], [14, 100, 3, 0, 0],
                        [8, 100, 3, 0, 0], [14, 140, 3, 0, 0],
                        [8, 140, 3, 0, 0], [14, 121, 3, 0, 0],
                        [8, 96,  3, 1, 0], [14, 100, 3, 2, 0],
                        [8, 40,  1, 1, 0], // Checkout 40
                    ],
                ],
            ],
        ],

        // MATCH 7: qwerty3 (9) vs qwerty4 (11) | 301 | 2 - 1 (Winner: 9)
        [
            'homeId' => 9, 'awayId' => 11, 'homeLegs' => 2, 'awayLegs' => 1, 'startScore' => 301, 'winnerId' => 9,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 11,
                    'visits' => [
                        [9, 85,  3, 0, 0], [11, 140, 3, 0, 0],
                        [9, 100, 3, 0, 0], [11, 101, 3, 0, 0],
                        [9, 76,  3, 1, 0], [11, 60,  2, 1, 0], // Checkout 60
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 9,
                    'visits' => [
                        [11, 100, 3, 0, 0], [9, 180, 3, 0, 0],
                        [11, 121, 3, 0, 0], [9, 121, 3, 1, 0], // Checkout 121 (Bull finish!)
                    ],
                ],
                [
                    'legNumber' => 3, 'winnerId' => 9,
                    'visits' => [
                        [9, 100, 3, 0, 0], [11, 125, 3, 0, 0],
                        [9, 141, 3, 0, 0], [11, 136, 3, 1, 0],
                        [9, 60,  2, 1, 0], // Checkout 60
                    ],
                ],
            ],
        ],

        // MATCH 8: qwerty (7) vs qwerty4 (11) | 501 | 1 - 2 (Winner: 11)
        [
            'homeId' => 7, 'awayId' => 11, 'homeLegs' => 1, 'awayLegs' => 2, 'startScore' => 501, 'winnerId' => 11,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 7,
                    'visits' => [
                        [7, 140, 3, 0, 0], [11, 140, 3, 0, 0],
                        [7, 140, 3, 0, 0], [11, 100, 3, 0, 0],
                        [7, 125, 3, 0, 0], [11, 140, 3, 0, 0],
                        [7, 96,  2, 1, 0], // Checkout 96
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 11,
                    'visits' => [
                        [11, 180, 3, 0, 0], [7, 100, 3, 0, 0],
                        [11, 140, 3, 0, 0], [7, 121, 3, 0, 0],
                        [11, 100, 3, 0, 0], [7, 140, 3, 0, 0],
                        [11, 81,  2, 1, 0], // Checkout 81
                    ],
                ],
                [
                    'legNumber' => 3, 'winnerId' => 11,
                    'visits' => [
                        [7, 100, 3, 0, 0], [11, 125, 3, 0, 0],
                        [7, 140, 3, 0, 0], [11, 140, 3, 0, 0],
                        [7, 135, 3, 0, 0], [11, 100, 3, 0, 0],
                        [7, 90,  3, 1, 0], [11, 136, 3, 1, 0], // Checkout 136
                    ],
                ],
            ],
        ],

        // MATCH 9: qwerty (7) vs myTest1 (14) | 301 | 2 - 0 (Winner: 7)
        [
            'homeId' => 7, 'awayId' => 14, 'homeLegs' => 2, 'awayLegs' => 0, 'startScore' => 301, 'winnerId' => 7,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 7,
                    'visits' => [
                        [7, 140, 3, 0, 0], [14, 100, 3, 0, 0],
                        [7, 101, 3, 0, 0], [14, 121, 3, 0, 0],
                        [7, 60,  2, 1, 0], // Checkout 60
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 7,
                    'visits' => [
                        [14, 140, 3, 0, 0], [7, 125, 3, 0, 0],
                        [14, 100, 3, 0, 0], [7, 100, 3, 0, 0],
                        [14, 50,  3, 1, 0], [7, 76,  2, 1, 0], // Checkout 76
                    ],
                ],
            ],
        ],

        // MATCH 10: qwerty2 (8) vs qwerty3 (9) | 501 | 2 - 1 (Winner: 8)
        [
            'homeId' => 8, 'awayId' => 9, 'homeLegs' => 2, 'awayLegs' => 1, 'startScore' => 501, 'winnerId' => 8,
            'legs' => [
                [
                    'legNumber' => 1, 'winnerId' => 8,
                    'visits' => [
                        [8, 100, 3, 0, 0], [9, 85,  3, 0, 0],
                        [8, 140, 3, 0, 0], [9, 100, 3, 0, 0],
                        [8, 121, 3, 0, 0], [9, 95,  3, 0, 0],
                        [8, 100, 3, 0, 0], [9, 110, 3, 0, 0],
                        [8, 40,  1, 1, 0], // Checkout 40
                    ],
                ],
                [
                    'legNumber' => 2, 'winnerId' => 9,
                    'visits' => [
                        [9, 140, 3, 0, 0], [8, 100, 3, 0, 0],
                        [9, 100, 3, 0, 0], [8, 81,  3, 0, 0],
                        [9, 125, 3, 0, 0], [8, 140, 3, 0, 0],
                        [9, 96,  3, 1, 0], [8, 150, 3, 1, 1], 
                        [9, 40,  2, 1, 0], 
                    ],
                ],
                [
                    'legNumber' => 3, 'winnerId' => 8,
                    'visits' => [
                        [8, 180, 3, 0, 0], [9, 100, 3, 0, 0],
                        [8, 100, 3, 0, 0], [9, 121, 3, 0, 0],
                        [8, 140, 3, 0, 0], [9, 100, 3, 0, 0],
                        [8, 81,  2, 1, 0], // Checkout 81
                    ],
                ],
            ],
        ],
    ];

    foreach ($matchesData as $m) {
        $insertMatch->execute([
            ':homeId'     => $m['homeId'],
            ':awayId'     => $m['awayId'],
            ':homeLegs'   => $m['homeLegs'],
            ':awayLegs'   => $m['awayLegs'],
            ':startScore' => $m['startScore'],
            ':winnerId'   => $m['winnerId'],
        ]);
        $matchId = (int) $conn->lastInsertId();

        foreach ($m['legs'] as $l) {
            $insertLeg->execute([
                ':matchId'   => $matchId,
                ':legNumber' => $l['legNumber'],
                ':winnerId'  => $l['winnerId'],
            ]);
            $legId = (int) $conn->lastInsertId();

            foreach ($l['visits'] as [$playerId, $score, $dartsThrown, $dartsAtDouble, $isBust]) {
                $insertVisit->execute([
                    ':legId'         => $legId,
                    ':playerId'      => $playerId,
                    ':score'         => $score,
                    ':dartsThrown'   => $dartsThrown,
                    ':dartsAtDouble' => $dartsAtDouble,
                    ':isBust'        => $isBust,
                ]);
            }
        }
    }

    // Sync myUsers wins & total_games with the seeded matches
    $conn->exec('
        UPDATE myUsers u
        SET
            total_games = (SELECT COUNT(*) FROM matches m WHERE m.homeId = u.userId OR m.awayId = u.userId),
            wins        = (SELECT COUNT(*) FROM matches m WHERE m.winnerId = u.userId)
        WHERE u.userId IN (7, 8, 9, 11, 14)
    ');

    if ($conn->inTransaction()) {
        $conn->commit();
    }
    echo "Database seeded successfully with 10 matches, 25 legs, and all visits!\n";
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    echo "Seeding failed: " . $e->getMessage() . "\n";
}