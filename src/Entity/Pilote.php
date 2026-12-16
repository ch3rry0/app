<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Pilote
{
    public const STATUT_TITULAIRE = 'titulaire';
    public const STATUT_RESERVISTE = 'reserviste';
    public const STATUT_SUSPENDU = 'suspendu';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'Le prénom du pilote est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 50,
        minMessage: 'Le prénom doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le prénom ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $prenom = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom du pilote est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 150,
        minMessage: 'Le nom doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $nom = null;

    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotNull(message: 'Les points de licence sont obligatoires.')]
    #[Assert\Type(type: 'integer', message: 'Les points de licence doivent être un entier.')]
    private int $pointsLicence = 12;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Choice(
        choices: [self::STATUT_TITULAIRE, self::STATUT_RESERVISTE, self::STATUT_SUSPENDU],
        message: 'Le statut doit être titulaire, reserviste ou suspendu.'
    )]
    private string $statut = self::STATUT_RESERVISTE;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(message: 'La date de début en Formule 1 est obligatoire.')]
    private ?\DateTimeImmutable $dateDebutF1 = null;

    #[ORM\ManyToOne(inversedBy: 'pilotes')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Un pilote doit obligatoirement appartenir à une écurie.')]
    private ?Ecurie $ecurie = null;

    /**
     * @var Collection<int, Infraction>
     */
    #[ORM\OneToMany(targetEntity: Infraction::class, mappedBy: 'pilote')]
    private Collection $infractions;

    public function __construct()
    {
        $this->infractions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrenom(): ?string
    {
        return $this->prenom;
    }

    public function setPrenom(string $prenom): static
    {
        $this->prenom = $prenom;

        return $this;
    }

    public function getNom(): ?string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getPointsLicence(): int
    {
        return $this->pointsLicence;
    }

    public function setPointsLicence(int $pointsLicence): static
    {
        $this->pointsLicence = $pointsLicence;

        return $this;
    }

    public function getStatut(): string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDateDebutF1(): ?\DateTimeImmutable
    {
        return $this->dateDebutF1;
    }

    public function setDateDebutF1(\DateTimeImmutable $dateDebutF1): static
    {
        $this->dateDebutF1 = $dateDebutF1;

        return $this;
    }

    public function getEcurie(): ?Ecurie
    {
        return $this->ecurie;
    }

    public function setEcurie(?Ecurie $ecurie): static
    {
        $this->ecurie = $ecurie;

        return $this;
    }

    /**
     * @return Collection<int, Infraction>
     */
    public function getInfractions(): Collection
    {
        return $this->infractions;
    }

    public function addInfraction(Infraction $infraction): static
    {
        if (!$this->infractions->contains($infraction)) {
            $this->infractions->add($infraction);
            $infraction->setPilote($this);
        }

        return $this;
    }

    public function removeInfraction(Infraction $infraction): static
    {
        if ($this->infractions->removeElement($infraction)) {
            if ($infraction->getPilote() === $this) {
                $infraction->setPilote(null);
            }
        }

        return $this;
    }
}