<?php

namespace App\Controller;

use App\Config\GameStatus;
use App\Repository\GameRepository;
use App\Repository\PlayerRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class WinController extends AbstractController
{
    #[Route('/win', name: 'app_win')]
    public function index(GameRepository $gameRepository, PlayerRepository $playerRepository): Response
    {
        $finishedGame = $gameRepository->findOneBy(
            ['status' => GameStatus::FINISHED->value],
            ['id' => 'DESC']
        );

        $winnerName = null;
        if ($finishedGame && null !== $finishedGame->getWinner()) {
            $winner = $playerRepository->findOneBy(['id' => $finishedGame->getWinner()]);
            $winnerName = $winner?->getName();
        }

        return $this->render('win/index.html.twig', [
            'controller_name' => 'WinController',
            'winner' => $winnerName,
        ]);
    }
}
