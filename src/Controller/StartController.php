<?php

namespace App\Controller;

use App\Entity\Card;
use App\Repository\CardRepository;
use App\Repository\GameRepository;
use App\Repository\PlayerRepository;
use App\Services\GameService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class StartController extends AbstractController
{
    #[Route('/start', name: 'app_start')]
    public function index(CardRepository $cardRepository,GameService $gameService, EntityManagerInterface $entityManager, GameRepository $gameRepository, PlayerRepository $playerRepository): Response
    {
        $gameStarted = $gameRepository->findOneBy(["status"=>"in_progress"]);
        if (!$gameStarted) {
            $gameService->initGame($cardRepository, $entityManager, $gameRepository, $playerRepository);
        }
        return $this->redirectToRoute('app_play');
    }
}
