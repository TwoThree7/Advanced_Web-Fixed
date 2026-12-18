<?php

namespace Models;

use PDO;

// User class
class User
{
    //constuctor method
    public function __construct(
        int $id,
        string $name,
        string $dartsName,
        string $email,
        string $password,
        int $wins,
        int $totalGames,
        int $avatar
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->dartsName = $dartsName;
        $this->email = $email;
        $this->password = $password;
        $this->wins = $wins;
        $this->totalGames = $totalGames;
        $this->avatar = $avatar;
    }

    public int $id = 0;
    public string $name;
    public string $dartsName;
    public string $email;
    public string $password;
    public int $wins = 0;
    public int $totalGames = 0;
    public int $avatar = 1;

    public function getWinRate(): string
    {
        if ($this->totalGames === 0) {
            return "0%";
        }
        $rate = ($this->wins / $this->totalGames) * 100;
        return round($rate, 1) . "%";
    }
    public function edit(PDO $conn): bool
    {
        $query = "UPDATE myUsers
              SET name = :name, darts_name = :darts_name, email = :email, avatar = :avatar
              WHERE userId = :id";
        $statement = $conn->prepare($query);
        $statement->bindValue(':name', $this->name);
        $statement->bindValue(':darts_name', $this->dartsName);
        $statement->bindValue(':email', $this->email);
        $statement->bindValue(':avatar', $this->avatar, PDO::PARAM_INT);
        $statement->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $statement->execute();
    }

    public function delete(PDO $conn): bool
    {
        $query = "DELETE FROM myUsers WHERE userId = :id";
        $statement = $conn->prepare($query);
        $statement->bindValue(':id', $this->id, PDO::PARAM_INT);
        return $statement->execute();
    }
    // build a User from a row of the myUsers table
    public static function fromRow(array $row): User
    {
        return new User(
            (int) $row['userId'],
            (string) ($row['name'] ?? ''),
            (string) ($row['darts_name'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['password'] ?? ''),
            (int) ($row['wins'] ?? 0),
            (int) ($row['total_games'] ?? $row['totalGames'] ?? 0),
            (int) ($row['avatar'] ?? 1)
        );
    }
    
}
