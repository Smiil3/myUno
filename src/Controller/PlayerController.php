<?php

namespace App\Controller;

use App\Repository\CardRepository;
use App\Repository\GameRepository;
use App\Repository\PlayerRepository;
use App\Services\GameService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PlayerController extends AbstractController
{
    #[Route('/player/{id}', name: 'app_player')]
    public function index(int $id, GameService $gameService, EntityManagerInterface $entityManager, CardRepository $cardRepository, GameRepository $gameRepository, PlayerRepository $playerRepository): Response
    {
        $isAWin = false;
        $gameService->updateIsPlayablePlayerCardsStatus($entityManager, $gameRepository, $cardRepository, $playerRepository);
        if($id == 0){
        $hasDrawn = $gameService->drawCard($cardRepository, $entityManager, $gameRepository, $playerRepository);
        if (!$hasDrawn) {
            return $this->redirectToRoute('app_play', [
                'nextToPlay' => 'player',
            ]);
        }
        } else {
        //Player should play
        $isAWin = $gameService->playPlayer($id, $entityManager, $cardRepository, $gameRepository, $playerRepository);
        }
        if ($isAWin) {
            return $this->redirectToRoute('app_win');
        }

        //Next player (ennemy)
        return $this->redirectToRoute('app_play', [
            'nextToPlay' => 'ennemy',
        ]);
    }

}
