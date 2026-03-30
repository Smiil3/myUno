<?php

namespace App\Controller;

use App\Config\GameStatus;
use App\Repository\CardRepository;
use App\Repository\GameRepository;
use App\Repository\PlayerRepository;
use App\Services\GameService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class EnnemyController extends AbstractController
{
    #[Route('/ennemy', name: 'app_ennemy')]
    public function index(EntityManagerInterface $entityManager, CardRepository $cardRepository, GameRepository $gameRepository, PlayerRepository $playerRepository, GameService $gameService): Response
    {
        $isAWin = false;
        //Ennemy should play
        $gameService->updateIsPlayablePlayerCardsStatus($entityManager, $gameRepository, $cardRepository, $playerRepository);
        $isAWin = $gameService->playEnnemy($gameRepository, $playerRepository, $entityManager, $cardRepository);
        if ($isAWin) {
            return $this->redirectToRoute('app_win');
        }


        //Handle next player
        $game = $gameRepository->findOneBy(["status"=>GameStatus::IN_PROGRESS->value]);
        $currentPlayer = $playerRepository->findOneBy(["id"=>$game->getCurrentPlayer()]);
        if ($currentPlayer->isComputer()) {
            return $this->redirectToRoute('app_play', [
                'nextToPlay' => 'ennemy',
            ]);
        } else {
            $gameService->updateIsPlayablePlayerCardsStatus($entityManager, $gameRepository, $cardRepository, $playerRepository);
            return $this->redirectToRoute('app_play', [
                'nextToPlay' => 'player',
            ]);
        }
    }
}
