<?php

namespace App\Controller;

use App\Entity\Ecurie;
use App\Entity\Pilote;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api')]
class EcuriePiloteController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
        private readonly LoggerInterface $logger
    ) {
    }

    #[Route('/ecuries/{id}/pilotes', name: 'api_ecurie_update_pilotes', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function updatePilotes(int $id, Request $request): JsonResponse
    {
        $ecurie = $this->entityManager->getRepository(Ecurie::class)->find($id);

        if ($ecurie === null) {
            $this->logger->warning('Tentative de modification des pilotes d\'une écurie introuvable.', ['ecurie_id' => $id]);
            return $this->json(['error' => 'Écurie introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || !isset($data['pilotes']) || !is_array($data['pilotes'])) {
            return $this->json(
                ['error' => 'Le corps JSON doit contenir un tableau "pilotes".'],
                Response::HTTP_BAD_REQUEST
            );
        }

        if (count($data['pilotes']) > 3) {
            return $this->json(
                ['error' => 'Une écurie ne peut pas avoir plus de 3 pilotes.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $titulairesCount = 0;
        foreach ($data['pilotes'] as $item) {
            if (!is_array($item) || !isset($item['id']) || !is_int($item['id'])) {
                return $this->json(
                    ['error' => 'Chaque élément de "pilotes" doit contenir un "id" entier.'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $statut = $item['statut'] ?? Pilote::STATUT_RESERVISTE;
            if (!in_array($statut, [Pilote::STATUT_TITULAIRE, Pilote::STATUT_RESERVISTE, Pilote::STATUT_SUSPENDU], true)) {
                return $this->json(
                    ['error' => 'Statut invalide (titulaire, reserviste ou suspendu).'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            if ($statut === Pilote::STATUT_TITULAIRE) {
                $titulairesCount++;
            }
        }

        if ($titulairesCount > 2) {
            return $this->json(
                ['error' => 'Une écurie ne peut pas avoir plus de 2 pilotes titulaires.'],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $piloteRepo = $this->entityManager->getRepository(Pilote::class);
        $nouveauxPilotes = [];

        foreach ($data['pilotes'] as $item) {
            $pilote = $piloteRepo->find($item['id']);
            if ($pilote === null) {
                return $this->json(
                    ['error' => sprintf('Pilote #%d introuvable.', $item['id'])],
                    Response::HTTP_NOT_FOUND
                );
            }

            // Si le pilote est suspendu, on ne le repasse pas titulaire sans vérification
            $nouveauStatut = $item['statut'] ?? $pilote->getStatut();
            if ($pilote->getStatut() === Pilote::STATUT_SUSPENDU && $nouveauStatut === Pilote::STATUT_TITULAIRE) {
                return $this->json(
                    ['error' => 'Un pilote suspendu (< 1 point) ne peut pas être titulaire.'],
                    Response::HTTP_UNPROCESSABLE_ENTITY
                );
            }

            $pilote->setStatut($nouveauStatut);
            $pilote->setEcurie($ecurie);

            $violations = $this->validator->validate($pilote);
            if (count($violations) > 0) {
                $errors = [];
                foreach ($violations as $violation) {
                    $errors[] = $violation->getMessage();
                }
                return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            $nouveauxPilotes[] = $pilote;
        }

        // Remplace la liste des pilotes de l'écurie (chaque pilote garde obligatoirement une écurie)
        foreach ($ecurie->getPilotes()->toArray() as $ancienPilote) {
            if (!in_array($ancienPilote, $nouveauxPilotes, true)) {
                $ecurie->removePilote($ancienPilote);
            }
        }

        foreach ($nouveauxPilotes as $pilote) {
            $ecurie->addPilote($pilote);
            $this->entityManager->persist($pilote);
        }

        $violationsEcurie = $this->validator->validate($ecurie);
        if (count($violationsEcurie) > 0) {
            $errors = [];
            foreach ($violationsEcurie as $violation) {
                $errors[] = $violation->getMessage();
            }
            return $this->json(['errors' => $errors], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $this->entityManager->flush();

        $this->logger->info('Pilotes de l\'écurie mis à jour.', [
            'ecurie_id' => $ecurie->getId(),
            'nb_pilotes' => count($nouveauxPilotes),
        ]);

        return $this->json([
            'id' => $ecurie->getId(),
            'nom' => $ecurie->getNom(),
            'marqueMoteur' => $ecurie->getMarqueMoteur(),
            'pilotes' => array_map(static fn (Pilote $p): array => [
                'id' => $p->getId(),
                'prenom' => $p->getPrenom(),
                'nom' => $p->getNom(),
                'statut' => $p->getStatut(),
                'pointsLicence' => $p->getPointsLicence(),
                'dateDebutF1' => $p->getDateDebutF1()?->format('Y-m-d'),
            ], $ecurie->getPilotes()->toArray()),
        ], Response::HTTP_OK);
    }

    #[Route('/pilotes/titulaires', name: 'api_pilotes_titulaires', methods: ['GET'])]
    public function listTitulaires(): JsonResponse
    {
        $titulaires = $this->entityManager
            ->getRepository(Pilote::class)
            ->findBy(['statut' => Pilote::STATUT_TITULAIRE]);

        $data = array_map(static function (Pilote $pilote): array {
            $ecurie = $pilote->getEcurie();

            return [
                'id' => $pilote->getId(),
                'prenom' => $pilote->getPrenom(),
                'nom' => $pilote->getNom(),
                'pointsLicence' => $pilote->getPointsLicence(),
                'dateDebutF1' => $pilote->getDateDebutF1()?->format('Y-m-d'),
                'ecurie' => $ecurie !== null ? [
                    'id' => $ecurie->getId(),
                    'nom' => $ecurie->getNom(),
                    'marqueMoteur' => $ecurie->getMarqueMoteur(),
                ] : null,
            ];
        }, $titulaires);

        $this->logger->info('Liste des pilotes titulaires consultée.', ['total' => count($data)]);

        return $this->json([
            'total' => count($data),
            'pilotes' => $data,
        ], Response::HTTP_OK);
    }
}