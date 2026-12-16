<?php

namespace App\Entity;
 
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
class Ecurie
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Assert\NotBlank(message: 'Le nom de l\'écurie est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Le nom de l\'écurie doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'Le nom de l\'écurie ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $nom = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'La marque du moteur est obligatoire.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'La marque du moteur doit contenir au moins {{ limit }} caractères.',
        maxMessage: 'La marque du moteur ne peut pas dépasser {{ limit }} caractères.'
    )]
    private ?string $marqueMoteur = null;

    /**
     * @var Collection<int, Pilote>
     */
    #[ORM\OneToMany(targetEntity: Pilote::class, mappedBy: 'ecurie', cascade: ['persist'])]
    private Collection $pilotes;

    /**
     * @var Collection<int, Infraction>
     */
    #[ORM\OneToMany(targetEntity: Infraction::class, mappedBy: 'ecurie')]
    private Collection $infractions;

    public function __construct()
    {
        $this->pilotes = new ArrayCollection();
        $this->infractions = new ArrayCollection();
    }

    #[Assert\Callback]
    public function validatePilotesRules(ExecutionContextInterface $context): void
    {
        if ($this->pilotes->count() > 3) {
            $context->buildViolation('Une écurie ne peut pas avoir plus de 3 pilotes.')
                ->atPath('pilotes')
                ->addViolation();
        }

        $titulairesCount = 0;
        foreach ($this->pilotes as $pilote) {
            if ($pilote->getStatut() === Pilote::STATUT_TITULAIRE) {
                $titulairesCount++;
            }
        }

        if ($titulairesCount > 2) {
            $context->buildViolation('Une écurie ne peut pas avoir plus de 2 pilotes titulaires.')
                ->atPath('pilotes')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getMarqueMoteur(): ?string
    {
        return $this->marqueMoteur;
    }

    public function setMarqueMoteur(string $marqueMoteur): static
    {
        $this->marqueMoteur = $marqueMoteur;

        return $this;
    }

    /**
     * @return Collection<int, Pilote>
     */
    public function getPilotes(): Collection
    {
        return $this->pilotes;
    }

    public function addPilote(Pilote $pilote): static
    {
        if (!$this->pilotes->contains($pilote)) {
            $this->pilotes->add($pilote);
            $pilote->setEcurie($this);
        }

        return $this;
    }

    public function removePilote(Pilote $pilote): static
    {
        if ($this->pilotes->removeElement($pilote)) {
            if ($pilote->getEcurie() === $this) {
                $pilote->setEcurie(null);
            }
        }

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
            $infraction->setEcurie($this);
        }

        return $this;
    }

    public function removeInfraction(Infraction $infraction): static
    {
        if ($this->infractions->removeElement($infraction)) {
            if ($infraction->getEcurie() === $this) {
                $infraction->setEcurie(null);
            }
        }

        return $this;
    }
}