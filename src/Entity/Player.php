<?php

namespace App\Entity;

use App\Repository\PlayerRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PlayerRepository::class)]
class Player
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private ?int $game_id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    #[ORM\Column]
    private ?bool $is_computer = null;

    #[ORM\Column]
    private ?bool $ignore_next_turn = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGameId(): ?int
    {
        return $this->game_id;
    }

    public function setGameId(int $game_id): static
    {
        $this->game_id = $game_id;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function isComputer(): ?bool
    {
        return $this->is_computer;
    }

    public function setIsComputer(bool $is_computer): static
    {
        $this->is_computer = $is_computer;

        return $this;
    }

    public function isIgnoreNextTurn(): ?bool
    {
        return $this->ignore_next_turn;
    }

    public function setIgnoreNextTurn(bool $ignore_next_turn): static
    {
        $this->ignore_next_turn = $ignore_next_turn;

        return $this;
    }
}
