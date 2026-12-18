<?php
namespace Models;

use LogicException;

class Knockout extends Tournament
{
    public string $type = 'Knockout';

    //this function will utilise the format which awards byes to players
    //when the size of the player array isnt an even power of 2
    /** @return DartsMatch[] */
    public function generateFixtures(): array
    {
        $count = count($this->players);
        if ($count < 2) {
            throw new LogicException('Knockout requires at least 2 players');
        }
        //This will find the next power of 2
        $bracketNum = 1 << (int) ceil(log($count, 2));
        $byeRounds = $bracketNum - $count;

        $tournamentFixtures = [];
        for ($x = 0; $x < $byeRounds; $x++) {
            $tournamentFixtures[] = new DartsMatch($this->players[$x]); //bye
        }
        $play = array_slice($this->players, $byeRounds);
        $y = count($play);
        for ($z = 0; $z < intdiv($y, 2); $z++) {
            $tournamentFixtures[] = new DartsMatch($play[$z], $play[$y - 1 - $z]);
        }

        return $tournamentFixtures;
    }
}
