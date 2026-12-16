<?php

namespace App\DataFixtures;

use App\Entity\Ecurie;
use App\Entity\Infraction;
use App\Entity\Pilote;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        // 1. Utilisateurs (ADMIN et USER standard)
        $admin = new User();
        $admin->setEmail('admin@f1-api.local');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, 'Admin1234!'));
        $manager->persist($admin);

        $user = new User();
        $user->setEmail('steward@f1-api.local');
        $user->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, 'User1234!'));
        $manager->persist($user);

        // 2. Au moins 5 écuries, chacune avec exactement 3 pilotes (max 2 titulaires)
        $ecuriesData = [
            [
                'nom' => 'Scuderia Ferrari',
                'moteur' => 'Ferrari',
                'pilotes' => [
                    ['Charles', 'Leclerc', Pilote::STATUT_TITULAIRE, 12, '2018-03-25'],
                    ['Lewis', 'Hamilton', Pilote::STATUT_TITULAIRE, 10, '2007-03-18'],
                    ['Antonio', 'Giovinazzi', Pilote::STATUT_RESERVISTE, 12, '2017-04-02'],
                ],
            ],
            [
                'nom' => 'Red Bull Racing',
                'moteur' => 'Honda RBPT',
                'pilotes' => [
                    ['Max', 'Verstappen', Pilote::STATUT_TITULAIRE, 9, '2015-03-15'],
                    ['Liam', 'Lawson', Pilote::STATUT_TITULAIRE, 12, '2023-08-27'],
                    ['Ayumu', 'Iwasa', Pilote::STATUT_RESERVISTE, 12, '2024-04-05'],
                ],
            ],
            [
                'nom' => 'Mercedes-AMG Petronas',
                'moteur' => 'Mercedes',
                'pilotes' => [
                    ['George', 'Russell', Pilote::STATUT_TITULAIRE, 11, '2019-03-17'],
                    ['Andrea', 'Antonelli', Pilote::STATUT_TITULAIRE, 12, '2025-03-16'],
                    ['Valtteri', 'Bottas', Pilote::STATUT_RESERVISTE, 12, '2013-03-17'],
                ],
            ],
            [
                'nom' => 'McLaren Formula 1 Team',
                'moteur' => 'Mercedes',
                'pilotes' => [
                    ['Lando', 'Norris', Pilote::STATUT_TITULAIRE, 12, '2019-03-17'],
                    ['Oscar', 'Piastri', Pilote::STATUT_TITULAIRE, 12, '2023-03-05'],
                    ['Ryo', 'Hirakawa', Pilote::STATUT_RESERVISTE, 12, '2024-12-06'],
                ],
            ],
            [
                'nom' => 'Aston Martin Aramco',
                'moteur' => 'Aston Martin',
                'pilotes' => [
                    ['Fernando', 'Alonso', Pilote::STATUT_TITULAIRE, 8, '2001-03-04'],
                    ['Lance', 'Stroll', Pilote::STATUT_TITULAIRE, 12, '2017-03-26'],
                    ['Felipe', 'Drugovich', Pilote::STATUT_RESERVISTE, 12, '2023-03-03'],
                ],
            ],
        ];

        $pilotesCrees = [];
        $ecuriesCreees = [];

        foreach ($ecuriesData as $data) {
            $ecurie = new Ecurie();
            $ecurie->setNom($data['nom']);
            $ecurie->setMarqueMoteur($data['moteur']);

            foreach ($data['pilotes'] as [$prenom, $nom, $statut, $points, $dateDebut]) {
                $pilote = new Pilote();
                $pilote->setPrenom($prenom);
                $pilote->setNom($nom);
                $pilote->setStatut($statut);
                $pilote->setPointsLicence($points);
                $pilote->setDateDebutF1(new \DateTimeImmutable($dateDebut));

                $ecurie->addPilote($pilote);
                $manager->persist($pilote);
                $pilotesCrees[] = $pilote;
            }

            $manager->persist($ecurie);
            $ecuriesCreees[] = $ecurie;
        }

        // 3. Exemples d'infractions (sur un pilote OU sur une écurie, amende et/ou pénalité <= 12 pts)
        $inf1 = new Infraction();
        $inf1->setNomCourse('Grand Prix de Monaco');
        $inf1->setDescription('Dépassement de la vitesse autorisée dans la voie des stands.');
        $inf1->setDateInfraction(new \DateTimeImmutable('2026-05-24 14:30:00'));
        $inf1->setAmendeEuros(1000);
        $inf1->setPenalitePoints(0);
        $inf1->setPilote($pilotesCrees[0]); // Charles Leclerc
        $manager->persist($inf1);

        $inf2 = new Infraction();
        $inf2->setNomCourse('Grand Prix de Silverstone');
        $inf2->setDescription('Collision évitable au virage Copse.');
        $inf2->setDateInfraction(new \DateTimeImmutable('2026-07-05 15:15:00'));
        $inf2->setAmendeEuros(0);
        $inf2->setPenalitePoints(2);
        $inf2->setPilote($pilotesCrees[3]); // Max Verstappen
        $manager->persist($inf2);

        $inf3 = new Infraction();
        $inf3->setNomCourse('Grand Prix de Monza');
        $inf3->setDescription('Relâchement dangereux d\'une monoplace lors d\'un arrêt au stand.');
        $inf3->setDateInfraction(new \DateTimeImmutable('2026-09-06 15:45:00'));
        $inf3->setAmendeEuros(5000);
        $inf3->setPenalitePoints(0);
        $inf3->setEcurie($ecuriesCreees[0]); // Scuderia Ferrari
        $manager->persist($inf3);

        $manager->flush();
    }
}