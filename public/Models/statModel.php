<?php

namespace Models;

use PDO;

class statModel
{
    public float $threeDartAvg = 0.0;
    public float $wins = 0.0;
    public int $dartsThrown = 0;

    public function getThreeDartAvg(PDO $conn, ?int $id = null): float
    {
        // get the userbases global average
        if ($id === null) {
            $query = "SELECT AVG(score) FROM visits";
            $statement = $conn->prepare($query);
        }
        // get the players personal average
        else {
            $query = "SELECT AVG(score) FROM visits WHERE playerId = :id ";
            $statement = $conn->prepare($query);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
        }

        $statement->execute();
        $this->threeDartAvg = round((float) ($statement->fetchColumn() ?? 0), 2);
        return $this->threeDartAvg;
    }

    public function getWins(PDO $conn, ?int $id = null): float
    {
        if ($id === null) {
            $query = "SELECT wins FROM myUsers";
            $statement = $conn->prepare($query);
            $statement->execute();
            $rows = $statement->fetchAll(PDO::FETCH_COLUMN);
            $this->wins = (float) array_sum(array_map('floatval', $rows));
        } else {
            $query = "SELECT wins FROM myUsers WHERE userId = :id";
            $statement = $conn->prepare($query);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();
            $this->wins = (float) ($statement->fetchColumn() ?? 0);
        }

        return $this->wins;
    }

    public function getDartsThrown(PDO $conn, ?int $id = null): int
    {
        if ($id === null) {
            $query = "SELECT SUM(dartsThrown) FROM visits";
            $statement = $conn->prepare($query);
        } else {
            $query = "SELECT SUM(dartsThrown) FROM visits WHERE playerId = :id";
            $statement = $conn->prepare($query);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
        }

        $statement->execute();
        $this->dartsThrown = (int) ($statement->fetchColumn() ?? 0);
        return $this->dartsThrown;
    }
}
