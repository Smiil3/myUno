<?php

namespace App\Services;

use App\Config\GameStatus;
use App\Entity\Card;
use App\Entity\Game;
use App\Entity\Player;
use App\Repository\CardRepository;
use App\Repository\GameRepository;
use App\Repository\PlayerRepository;
use Doctrine\ORM\EntityManagerInterface;
class GameService
{
    public function initGame(CardRepository $cardRepository, EntityManagerInterface $entityManager, GameRepository $gameRepository, PlayerRepository $playerRepository): void
    {
        // Games
        $currentGameId = count($gameRepository->findAll())+1;

        //Init default card
        $card = $this->_initCard($entityManager, $currentGameId, "TABLE");

        //Init computer players

        for ($i = 1; $i <= 3; $i++) {
             $this->_initPlayer($entityManager, $playerRepository, $currentGameId, "Player ".$i, true);
        }

        //Init our player
        $this->_initPlayer($entityManager, $playerRepository, $currentGameId, "The Goat", false);


        $game = new Game();
        $game->setStatus(GameStatus::IN_PROGRESS->value);
        $game->setCurrentPlayer(4);
        $game->setDirection(1);
        $game->setPendingDraw(0);
        $entityManager->persist($game);
        $game->setCurrentCardColor($card->getColor());
        $game->setCurrentCardValue($card->getValue());
        $entityManager->persist($game);
        $entityManager->flush();
        $this->updateIsPlayablePlayerCardsStatus($entityManager, $gameRepository, $cardRepository, $playerRepository);
    }

    private function _initCard(EntityManagerInterface $entityManager, int $gameId, string $cardLocation, ?int $playerId = null): Card
    {
        $availableCardColors = ['RED', 'BLUE', 'GREEN', 'YELLOW'];
        $availableCardValues = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', 'X', 'S', '+2'];
        $card = new Card();
        $card->setGameId($gameId);
        if($playerId) {
            $card->setPlayerId($playerId);
        }
        $card->setColor($availableCardColors[array_rand($availableCardColors)]);
        $card->setValue($availableCardValues[array_rand($availableCardValues)]);
        $card->setLocation($cardLocation);

        $entityManager->persist($card);
        $entityManager->flush();

        return $card;
    }

    private function _initPlayer(EntityManagerInterface $entityManager, PlayerRepository $playerRepository, int $gameId, string $name, bool $isComputer): Player
    {
        $currentPlayerId = count($playerRepository->findAll())+1;
        for ($i = 1; $i <= 7; $i++) {
            $this->_initCard($entityManager, $gameId, "HAND", $currentPlayerId);
        }


        $player = new Player();
        $player->setGameId($gameId);
        $player->setName($name);
        $player->setIsComputer($isComputer);
        $player->setIgnoreNextTurn( false);
        $entityManager->persist($player);
        $entityManager->flush();

        return $player;
    }

    public function getDataToDisplay(PlayerRepository $playerRepository, CardRepository $cardRepository, GameRepository $gameRepository): array {
        $dataToDisplay = [];

        $game = $gameRepository->findOneBy(["status" => GameStatus::IN_PROGRESS->value]);
        if (!$game) {
            return $dataToDisplay;
        }

        //Fetch computer players data
        $dataToDisplay = $this->_fetchComputerPlayersData($playerRepository, $cardRepository, $dataToDisplay, $game->getId());

        //Fetch real player data
        $dataToDisplay = $this->_fetchRealPlayerData($playerRepository, $cardRepository, $dataToDisplay, $game->getId(), $game->getCurrentPlayer());

        //Fetch last card on the table
        $dataToDisplay["table"] = $cardRepository->findOneBy(
            ["location" => "TABLE", "game_id" => $game->getId()],
            ["is_played" => "DESC"]
        );

        return $dataToDisplay;
    }

    public function playPlayer(int $id, EntityManagerInterface $entityManager, CardRepository $cardRepository, GameRepository $gameRepository, PlayerRepository $playerRepository) : bool {
        $isAWin = false;
        $game = $gameRepository->findOneBy(["status"=>GameStatus::IN_PROGRESS->value]);
        if (!$game) {
            return false;
        }
        $currentPlayer = $playerRepository->findOneBy(["id"=>$game->getCurrentPlayer()]);
        if (!$currentPlayer->isComputer()) {
            $isAWin = $this->playCard($cardRepository, $gameRepository, $playerRepository, $id, $entityManager);
        };
        return $isAWin;
    }

    public function playEnnemy(GameRepository $gameRepository, PlayerRepository $playerRepository, EntityManagerInterface $entityManager, CardRepository $cardRepository) : bool {
        $isAWin = false;
        $game = $gameRepository->findOneBy(["status"=>GameStatus::IN_PROGRESS->value]);
        if (!$game) {
            return false;
        }
        $currentPlayer = $playerRepository->findOneBy(["id"=>$game->getCurrentPlayer()]);
        if ($currentPlayer->isComputer()) {
            $isAWin = $this->playCard($cardRepository, $gameRepository, $playerRepository, $currentPlayer->getId(), $entityManager, true);
        }
        return $isAWin;
    }

    public function playCard(CardRepository $cardRepository, GameRepository $gameRepository, PlayerRepository $playerRepository, int $id, EntityManagerInterface $entityManager, ?bool $isComputerPlaying=false): bool
    {
        $game = $gameRepository->findOneBy(["status" => GameStatus::IN_PROGRESS->value]);
        if (!$game) {
            return false;
        }

        $cardPlayed = null;
        $playerIdWhoPlays = $game->getCurrentPlayer();

        if ($isComputerPlaying) {
            $playerIdWhoPlays = $id;
            $cardsPlayed = $cardRepository->findBy(["location"=>"HAND", "player_id" => $id]);

            //Check remaining cards
            if(count($cardsPlayed)>0) {
                foreach ($cardsPlayed as $card) {
                    if($card->isPlayable()) {
                        $cardPlayed = $card;
                        break;
                    }
                }
                if(!$cardPlayed) {
                    $this->drawCard($cardRepository, $entityManager, $gameRepository, $playerRepository, $id);
                    return false;
                }

            } else {
                $this->_finishGame($game, $playerIdWhoPlays, $entityManager);
                return true;
            }
        } else {
            $cardPlayed = $cardRepository->findOneBy(["id" => $id]);
            if (!$cardPlayed) {
                return false;
            }

            if (!$cardPlayed->isPlayable()) {
                return false;
            }

            if ($cardPlayed->getPlayerId() !== $playerIdWhoPlays || $cardPlayed->getLocation() !== 'HAND') {
                return false;
            }
        }

        //Change Cards props
        $cardPlayed->setLocation("TABLE");
        $cardPlayed->setIsPlayed(new \DateTimeImmutable());

        //Change Game props
        $game = $gameRepository->findOneBy(["status" => GameStatus::IN_PROGRESS->value]);
        $game->setCurrentCardColor($cardPlayed->getColor());
        $game->setCurrentCardValue($cardPlayed->getValue());

        $this->applyCardEffect($cardPlayed, $game, $playerRepository, $entityManager);

        $entityManager->flush();

        $remainingCards = $cardRepository->findBy(["location"=>"HAND", "player_id" => $playerIdWhoPlays]);
        if (count($remainingCards) === 0) {
            $this->_finishGame($game, $playerIdWhoPlays, $entityManager);
            return true;
        }

        $this->_passToNextPlayer($gameRepository, $playerRepository, $entityManager);
        $this->updateIsPlayablePlayerCardsStatus($entityManager, $gameRepository, $cardRepository, $playerRepository);
        return false;
    }

    public function drawCard(CardRepository $cardRepository ,EntityManagerInterface $entityManager, GameRepository $gameRepository, PlayerRepository $playerRepository, ?int $playerId = null): bool {
        $game = $gameRepository->findOneBy(["status" => GameStatus::IN_PROGRESS->value]);
        if (!$game) {
            return false;
        }

        $targetPlayerId = $playerId ?? $game->getCurrentPlayer();
        $pendingDraw = $game->getPendingDraw() ?? 0;

        if ($pendingDraw > 0 && $this->hasPlusTwoInHand($cardRepository, $targetPlayerId)) {
            // Pending +2: if player owns a +2, drawing is not allowed.
            return false;
        }

        $cardsToDraw = $game->getPendingDraw() > 0 ? $game->getPendingDraw() : 1;

        for ($i = 0; $i < $cardsToDraw; $i++) {
            $this->_initCard($entityManager,$game->getId(),"HAND",$targetPlayerId);
        }

        if ($game->getPendingDraw() > 0) {
            $game->setPendingDraw(0);
        }

        $this->_passToNextPlayer($gameRepository, $playerRepository, $entityManager);
        $this->updateIsPlayablePlayerCardsStatus($entityManager,$gameRepository,$cardRepository, $playerRepository);
        return true;
    }

    public function updateIsPlayablePlayerCardsStatus(EntityManagerInterface $entityManager,GameRepository $gameRepository, CardRepository $cardRepository, PlayerRepository $playerRepository): void {
        $game = $gameRepository->findOneBy(["status" => GameStatus::IN_PROGRESS->value]);
        if (!$game) {
            return;
        }

        $currentCardColor = $game->getCurrentCardColor();
        $currentCardValue = $game->getCurrentCardValue();
        $pendingDraw = $game->getPendingDraw() ?? 0;
        $playerId = $game->getCurrentPlayer();
        $playerCards = $cardRepository->findBy(["player_id"=>$playerId, "location"=>"HAND"]);

        foreach ($playerCards as $playerCard) {
            if ($pendingDraw > 0) {
                $playerCard->setIsPlayable($playerCard->getValue() === '+2');
            } elseif($playerCard->getColor() == $currentCardColor || $playerCard->getValue() == $currentCardValue) {
                $playerCard->setIsPlayable(true);
            } else {
                $playerCard->setIsPlayable(false);
            }
        }

        $realPlayer = $playerRepository->findOneBy(["game_id" => $game->getId(), "is_computer" => false]);
        if ($realPlayer && $realPlayer->getId() !== $playerId) {
            $realPlayerCards = $cardRepository->findBy(["player_id" => $realPlayer->getId(), "location" => "HAND"]);
            foreach ($realPlayerCards as $realPlayerCard) {
                $realPlayerCard->setIsPlayable(false);
            }
        }

        $entityManager->flush();
    }

    private function _fetchRealPlayerData(PlayerRepository $playerRepository, CardRepository $cardRepository, array $dataToDisplay, int $gameId, int $currentPlayerId): array
    {
        $player = $playerRepository->findOneBy(["is_computer" => false, "game_id" => $gameId]);
        if (!$player) {
            return $dataToDisplay;
        }

        $playerCards = $cardRepository->findBy(["player_id" => $player->getId(), "location" => "HAND", "game_id" => $gameId]);
        if ($player->getId() !== $currentPlayerId) {
            foreach ($playerCards as $playerCard) {
                $playerCard->setIsPlayable(false);
            }
        }

        $dataToDisplay["realUser"]["cards"] = $playerCards;
        $dataToDisplay["realUser"]["cardsCount"] = count($playerCards);
        $dataToDisplay["realUser"]["details"]["name"] = $player->getName();
        return $dataToDisplay;
    }

    private function _fetchComputerPlayersData(PlayerRepository $playerRepository, CardRepository $cardRepository, array $dataToDisplay, int $gameId): array
    {
        $players = $playerRepository->findBy(["is_computer" => true, "game_id" => $gameId]);
        foreach ($players as $player) {
            $dataToDisplay["computerPlayers"][$player->getId()]["cards"] = $cardRepository->findBy(["player_id" => $player->getId(), "game_id" => $gameId]);
            $dataToDisplay["computerPlayers"][$player->getId()]["cardsCount"] = count($cardRepository->findBy(["player_id" => $player->getId(), 'location' => "HAND", "game_id" => $gameId]));
            $dataToDisplay["computerPlayers"][$player->getId()]["details"]["name"] = $player->getName();
        }
        return $dataToDisplay;
    }

    private function _passToNextPlayer(GameRepository $gameRepository, PlayerRepository $playerRepository, EntityManagerInterface $entityManager): void
    {
        $game = $gameRepository->findOneBy(["status" => GameStatus::IN_PROGRESS->value]);
        if (!$game) {
            return;
        }

        $players = $playerRepository->findBy(["game_id" => $game->getId()], ["id" => "ASC"]);
        if (count($players) === 0) {
            return;
        }

        $currentPlayerId = $game->getCurrentPlayer();
        $playerIds = array_map(static fn(Player $player): int => $player->getId(), $players);
        $currentIndex = array_search($currentPlayerId, $playerIds, true);

        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $direction = $game->getDirection() >= 0 ? 1 : -1;
        $maxIndex = count($playerIds) - 1;
        $nextIndex = $currentIndex;

        do {
            $nextIndex += $direction;
            if ($nextIndex > $maxIndex) {
                $nextIndex = 0;
            }
            if ($nextIndex < 0) {
                $nextIndex = $maxIndex;
            }

            $candidatePlayer = $players[$nextIndex];
            if ($candidatePlayer->isIgnoreNextTurn()) {
                $candidatePlayer->setIgnoreNextTurn(false);
                continue;
            }

            $game->setCurrentPlayer($candidatePlayer->getId());
            $entityManager->flush();
            return;
        } while (true);
    }

    private function applyCardEffect(Card $cardPlayed, Game $game, PlayerRepository $playerRepository, EntityManagerInterface $entityManager): void
    {
        $cardValue = $cardPlayed->getValue();

        if ($cardValue === '+2') {
            $game->setPendingDraw(($game->getPendingDraw() ?? 0) + 2);
            return;
        }

        // Any non +2 card breaks a pending +2 chain.
        if (($game->getPendingDraw() ?? 0) > 0) {
            $game->setPendingDraw(0);
        }

        if ($cardValue === 'S') {
            $game->setDirection(($game->getDirection() ?? 1) * -1);
            return;
        }

        if ($cardValue === 'X') {
            $players = $playerRepository->findBy(["game_id" => $game->getId()], ["id" => "ASC"]);
            if (count($players) === 0) {
                return;
            }

            $playerIds = array_map(static fn(Player $player): int => $player->getId(), $players);
            $currentIndex = array_search($game->getCurrentPlayer(), $playerIds, true);
            if ($currentIndex === false) {
                return;
            }

            $direction = $game->getDirection() >= 0 ? 1 : -1;
            $skipIndex = $currentIndex + $direction;
            $maxIndex = count($playerIds) - 1;

            if ($skipIndex > $maxIndex) {
                $skipIndex = 0;
            }

            if ($skipIndex < 0) {
                $skipIndex = $maxIndex;
            }

            $players[$skipIndex]->setIgnoreNextTurn(true);
            $entityManager->persist($players[$skipIndex]);
        }
    }

    private function hasPlusTwoInHand(CardRepository $cardRepository, int $playerId): bool
    {
        return count($cardRepository->findBy([
            'player_id' => $playerId,
            'location' => 'HAND',
            'value' => '+2',
        ])) > 0;
    }

    private function _finishGame(Game $game, int $winnerId, EntityManagerInterface $entityManager): void
    {
        $game->setStatus(GameStatus::FINISHED->value);
        $game->setWinner($winnerId);
        $entityManager->flush();
    }
}

