<?php

namespace Models;

class scoringModel
{
    public function __construct(
        public int $userId = 0,
        public int $subtons = 0,
        public int $tons = 0,
        public int $oneEighties = 0,
        public int $dartsThrown = 0
    ) {}

    public function getSubTons(): int
    {
        return $this->subtons;
    }

    public function getTons(): int
    {
        return $this->tons;
    }

    public function get180(): int
    {
        return $this->oneEighties;
    }

    public function getDartsThrown(): int
    {
        return $this->dartsThrown;
    }

    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['userId'],
            (int) $row['subTon'],
            (int) $row['tons'],
            (int) $row['oneEighties'],
            (int) $row['totalDarts'] ?? 0,
        );
    }
}
