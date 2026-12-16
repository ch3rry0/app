<?php

namespace App\Service;

use App\Entity\Infraction;
use App\Entity\Pilote;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class InfractionService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Applique l'infraction, met à jour les points du pilote si concerné
     * et passe son statut à "suspendu" s'il possède moins de 1 point.
     */
    public function appliquerInfraction(Infraction $infraction): void
    {
        $penalite = $infraction->getPenalitePoints() ?? 0;

        if ($penalite > 12) {
            throw new \InvalidArgumentException('Impossible de dépasser 12 points d\'infraction.');
        }

        $pilote = $infraction->getPilote();

        if ($pilote !== null && $penalite > 0) {
            $nouveauxPoints = $pilote->getPointsLicence() - $penalite;
            $pilote->setPointsLicence($nouveauxPoints);

            if ($pilote->getPointsLicence() < 1) {
                $pilote->setStatut(Pilote::STATUT_SUSPENDU);
                $this->logger->warning('Pilote suspendu suite à une infraction (< 1 point).', [
                    'pilote_id' => $pilote->getId(),
                    'points_licence' => $pilote->getPointsLicence(),
                    'course' => $infraction->getNomCourse(),
                ]);
            }

            $this->entityManager->persist($pilote);
        }

        $this->entityManager->persist($infraction);
        $this->entityManager->flush();

        $this->logger->info('Infraction enregistrée via InfractionService.', [
            'infraction_id' => $infraction->getId(),
            'course' => $infraction->getNomCourse(),
            'amende_euros' => $infraction->getAmendeEuros() ?? 0,
            'penalite_points' => $penalite,
        ]);
    }
}