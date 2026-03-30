<?php

namespace App\Controller;

use App\Repository\CardRepository;
use App\Repository\GameRepository;
use App\Repository\PlayerRepository;
use App\Services\GameService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PlayController extends AbstractController
{
    #[Route('/play', name: 'app_play')]
    public function index(
        Request $request,
        GameService $gameService,
        EntityManagerInterface $entityManager,
        GameRepository $gameRepository,
        PlayerRepository $playerRepository,
        CardRepository $cardRepository
    ): Response {
        $nextToPlay = $request->query->get('nextToPlay');
        $dataToDisplay = $gameService->getDataToDisplay(
            $playerRepository,
            $cardRepository,
            $gameRepository
        );

        $shouldRedirectToEnnemy = ($nextToPlay === 'ennemy');

        return $this->render('play/index.html.twig', [
            'controller_name' => 'PlayController',
            'dataToDisplay' => $dataToDisplay,
            'shouldRedirectToEnnemy' => $shouldRedirectToEnnemy,
            'ennemyUrl' => $this->generateUrl('app_ennemy'),
            'redirectDelayMs' => 3000,
        ]);
    }
}
