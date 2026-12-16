<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
class Infraction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom de la course est obligatoire.')]
    #[Assert\Length(min: 2, max: 150)]
    private ?string $nomCourse = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank(message: 'La description de l\'infraction est obligatoire.')]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    #[Assert\NotNull(message: 'La date de l\'infraction est obligatoire.')]
    private ?\DateTimeImmutable $dateInfraction = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    #[Assert\PositiveOrZero(message: 'L\'amende ne peut pas être négative.')]
    private ?int $amendeEuros = null;

    #[ORM\Column(type: Types::INTEGER, nullable: true)]
    #[Assert\Range(
        min: 0,
        max: 12,
        notInRangeMessage: 'Les points d\'infraction doivent être compris entre {{ min }} et {{ max }}.'
    )]
    private ?int $penalitePoints = null;

    #[ORM\ManyToOne(inversedBy: 'infractions')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Pilote $pilote = null;

    #[ORM\ManyToOne(inversedBy: 'infractions')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Ecurie $ecurie = null;

    public function __construct()
    {
        $this->dateInfraction = new \DateTimeImmutable();
    }

    #[Assert\Callback]
    public function validateTargetAndSanction(ExecutionContextInterface $context): void
    {
        if ($this->pilote === null && $this->ecurie === null) {
            $context->buildViolation('L\'infraction doit concerner un pilote ou une écurie.')
                ->addViolation();
        }

        $hasAmende = ($this->amendeEuros ?? 0) > 0;
        $hasPenalite = ($this->penalitePoints ?? 0) > 0;

        if (!$hasAmende && !$hasPenalite) {
            $context->buildViolation('Une infraction doit comporter une amende (en euros) et/ou une pénalité (en points).')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomCourse(): ?string
    {
        return $this->nomCourse;
    }

    public function setNomCourse(string $nomCourse): static
    {
        $this->nomCourse = $nomCourse;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDateInfraction(): ?\DateTimeImmutable
    {
        return $this->dateInfraction;
    }

    public function setDateInfraction(\DateTimeImmutable $dateInfraction): static
    {
        $this->dateInfraction = $dateInfraction;

        return $this;
    }

    public function getAmendeEuros(): ?int
    {
        return $this->amendeEuros;
    }

    public function setAmendeEuros(?int $amendeEuros): static
    {
        $this->amendeEuros = $amendeEuros;

        return $this;
    }

    public function getPenalitePoints(): ?int
    {
        return $this->penalitePoints;
    }

    public function setPenalitePoints(?int $penalitePoints): static
    {
        $this->penalitePoints = $penalitePoints;

        return $this;
    }

    public function getPilote(): ?Pilote
    {
        return $this->pilote;
    }

    public function setPilote(?Pilote $pilote): static
    {
        $this->pilote = $pilote;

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
}