<?php

namespace App\Controller;

use App\Entity\Ecurie;
use App\Entity\Infraction;
use App\Entity\Pilote;
use App\Service\InfractionService;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/infractions')]
class InfractionController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        private readonly InfractionService $infractionService,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route('', name: 'api_infractions_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'JSON invalide.'], Response::HTTP_BAD_REQUEST);
        }

        $infraction = new Infraction();

        if (isset($data['nomCourse']) && is_string($data['nomCourse'])) {
            $infraction->setNomCourse($data['nomCourse']);
        }

        if (isset($data['description']) && is_string($data['description'])) {
            $infraction->setDescription($data['description']);
        }

        if (isset($data['dateInfraction']) && is_string($data['dateInfraction'])) {
            try {
                $infraction->setDateInfraction(new \DateTimeImmutable($data['dateInfraction']));
            } catch (\Exception) {
                return $this->json(
                    ['error' => 'Format de dateInfraction invalide.'],
                    Response::HTTP_BAD_REQUEST
                );
            }
        }

        if (array_key_exists('amendeEuros', $data) && $data['amendeEuros'] !== null) {
            if (!is_int($data['amendeEuros'])) {
                return $this->json(
                    ['error' => 'amendeEuros doit être un entier.'],
                    Response::HTTP_BAD_REQUEST
                );
            }
            $infraction->setAmendeEuros($data['amendeEuros']);
        }

        if (array_key_exists('penalitePoints', $data) && $data['penalitePoints'] !== null) {
            if (!is_int($data['penalitePoints'])) {
                return $this->json(
                    ['error' => 'penalitePoints doit être un entier.'],
                    Response::HTTP_BAD_REQUEST
                );
            }
            if ($data['penalitePoints'] > 12) {
                return $this->json(
                    ['error' => 'Impossible de dépasser 12 points d\'infraction.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }
            $infraction->setPenalitePoints($data['penalitePoints']);
        }

        if (isset($data['piloteId'])) {
            if (!is_int($data['piloteId'])) {
                return $this->json(['error' => 'piloteId doit être un entier.'], Response::HTTP_BAD_REQUEST);
            }
            $pilote = $this->entityManager->getRepository(Pilote::class)->find($data['piloteId']);
            if ($pilote === null) {
                return $this->json(['error' => 'Pilote introuvable.'], Response::HTTP_NOT_FOUND);
            }
            $infraction->setPilote($pilote);
        }

        if (isset($data['ecurieId'])) {
            if (!is_int($data['ecurieId'])) {
                return $this->json(['error' => 'ecurieId doit être un entier.'], Response::HTTP_BAD_REQUEST);
            }
            $ecurie = $this->entityManager->getRepository(Ecurie::class)->find($data['ecurieId']);
            if ($ecurie === null) {
                return $this->json(['error' => 'Écurie introuvable.'], Response::HTTP_NOT_FOUND);
            }
            $infraction->setEcurie($ecurie);
        }

        $violations = $this->validator->validate($infraction);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = $violation->getMessage();
            }
            return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $this->infractionService->appliquerInfraction($infraction);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $pilote = $infraction->getPilote();
        $ecurie = $infraction->getEcurie();

        return $this->json([
            'id' => $infraction->getId(),
            'nomCourse' => $infraction->getNomCourse(),
            'description' => $infraction->getDescription(),
            'dateInfraction' => $infraction->getDateInfraction()?->format('Y-m-d H:i:s'),
            'amendeEuros' => $infraction->getAmendeEuros(),
            'penalitePoints' => $infraction->getPenalitePoints(),
            'pilote' => $pilote !== null ? [
                'id' => $pilote->getId(),
                'prenom' => $pilote->getPrenom(),
                'nom' => $pilote->getNom(),
                'pointsLicence' => $pilote->getPointsLicence(),
                'statut' => $pilote->getStatut(),
            ] : null,
            'ecurie' => $ecurie !== null ? [
                'id' => $ecurie->getId(),
                'nom' => $ecurie->getNom(),
            ] : null,
        ], Response::HTTP_CREATED);
    }

    #[Route('', name: 'api_infractions_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $ecurieIdParam = $request->query->get('ecurieId');
        $piloteIdParam = $request->query->get('piloteId');
        $dateParam = $request->query->get('date');

        $ecurieId = null;
        if ($ecurieIdParam !== null) {
            if (!ctype_digit((string) $ecurieIdParam)) {
                return $this->json(
                    ['error' => 'Le paramètre ecurieId doit être un entier positif.'],
                    Response::HTTP_BAD_REQUEST
                );
            }
            $ecurieId = (int) $ecurieIdParam;
        }

        $piloteId = null;
        if ($piloteIdParam !== null) {
            if (!ctype_digit((string) $piloteIdParam)) {
                return $this->json(
                    ['error' => 'Le paramètre piloteId doit être un entier positif.'],
                    Response::HTTP_BAD_REQUEST
                );
            }
            $piloteId = (int) $piloteIdParam;
        }

        $dateObj = null;
        if ($dateParam !== null) {
            $parsedDate = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $dateParam);
            if ($parsedDate === false || $parsedDate->format('Y-m-d') !== (string) $dateParam) {
                return $this->json(
                    ['error' => 'Le paramètre date doit respecter le format YYYY-MM-DD.'],
                    Response::HTTP_BAD_REQUEST
                );
            }
            $dateObj = $parsedDate;
        }

        $infractions = $this->entityManager->getRepository(Infraction::class)->findAll();

        $filtrees = array_filter($infractions, static function (Infraction $inf) use ($ecurieId, $piloteId, $dateObj): bool {
            if ($ecurieId !== null && $inf->getEcurie()?->getId() !== $ecurieId) {
                return false;
            }
            if ($piloteId !== null && $inf->getPilote()?->getId() !== $piloteId) {
                return false;
            }
            if ($dateObj !== null && $inf->getDateInfraction()?->format('Y-m-d') !== $dateObj->format('Y-m-d')) {
                return false;
            }
            return true;
        });

        $result = array_map(static function (Infraction $inf): array {
            $pilote = $inf->getPilote();
            $ecurie = $inf->getEcurie();

            return [
                'id' => $inf->getId(),
                'nomCourse' => $inf->getNomCourse(),
                'description' => $inf->getDescription(),
                'dateInfraction' => $inf->getDateInfraction()?->format('Y-m-d H:i:s'),
                'amendeEuros' => $inf->getAmendeEuros(),
                'penalitePoints' => $inf->getPenalitePoints(),
                'pilote' => $pilote !== null ? [
                    'id' => $pilote->getId(),
                    'prenom' => $pilote->getPrenom(),
                    'nom' => $pilote->getNom(),
                    'statut' => $pilote->getStatut(),
                ] : null,
                'ecurie' => $ecurie !== null ? [
                    'id' => $ecurie->getId(),
                    'nom' => $ecurie->getNom(),
                ] : null,
            ];
        }, array_values($filtrees));

        $this->logger->info('Liste des infractions consultée.', [
            'total' => count($result),
            'ecurieId' => $ecurieId,
            'piloteId' => $piloteId,
            'date' => $dateObj?->format('Y-m-d'),
        ]);

        return $this->json([
            'total' => count($result),
            'infractions' => $result,
        ], Response::HTTP_OK);
    }
}