<?php

namespace App\Entity;

use App\Repository\GameRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: GameRepository::class)]
class Game
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $status = null;

    #[ORM\Column]
    private ?int $current_player = null;

    #[ORM\Column]
    private ?int $direction = null;

    #[ORM\Column(length: 255)]
    private ?string $current_card_color = null;

    #[ORM\Column(length: 255)]
    private ?string $current_card_value = null;

    #[ORM\Column(nullable: true)]
    private ?int $winner = null;

    #[ORM\Column]
    private ?int $pending_draw = 0;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCurrentPlayer(): ?int
    {
        return $this->current_player;
    }

    public function setCurrentPlayer(int $current_player): static
    {
        $this->current_player = $current_player;

        return $this;
    }

    public function getDirection(): ?int
    {
        return $this->direction;
    }

    public function setDirection(int $direction): static
    {
        $this->direction = $direction;

        return $this;
    }

    public function getCurrentCardColor(): ?string
    {
        return $this->current_card_color;
    }

    public function setCurrentCardColor(string $current_card_color): static
    {
        $this->current_card_color = $current_card_color;

        return $this;
    }

    public function getCurrentCardValue(): ?string
    {
        return $this->current_card_value;
    }

    public function setCurrentCardValue(string $current_card_value): static
    {
        $this->current_card_value = $current_card_value;

        return $this;
    }

    public function getWinner(): ?int
    {
        return $this->winner;
    }

    public function setWinner(?int $winner): static
    {
        $this->winner = $winner;

        return $this;
    }

    public function getPendingDraw(): ?int
    {
        return $this->pending_draw;
    }

    public function setPendingDraw(int $pending_draw): static
    {
        $this->pending_draw = $pending_draw;

        return $this;
    }
}
