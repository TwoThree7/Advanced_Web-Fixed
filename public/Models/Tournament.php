<?php
namespace Models;

class Tournament
{
    public int $rounds = 0;
    public array $players = [];
    //nullable type player id for winner
    public ?int $winnerId = null;

    public function addPlayer(User $player): void
    {
        $this->players[] = $player;
    }
}