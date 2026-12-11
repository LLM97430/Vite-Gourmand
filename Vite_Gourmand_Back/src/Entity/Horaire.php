<?php

namespace App\Entity;

use App\Repository\HoraireRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Serializer\Attribute\Groups;



#[ORM\Entity(repositoryClass: HoraireRepository::class)]
class Horaire
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['horaire:read'])]
    private ?int $id = null;

    #[Groups(['horaire:read'])]
    #[ORM\Column(length: 50)]
    private ?string $jour = null;

    #[Groups(['horaire:read'])]
    #[ORM\Column(length: 50)]
    private ?string $heureOuverture = null;

    #[Groups(['horaire:read'])]
    #[ORM\Column(length: 50)]
    private ?string $heureFermeture = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getJour(): ?string
    {
        return $this->jour;
    }

    public function setJour(string $jour): static
    {
        $this->jour = $jour;

        return $this;
    }

    public function getHeureOuverture(): ?string
    {
        return $this->heureOuverture;
    }

    public function setHeureOuverture(string $heureOuverture): static
    {
        $this->heureOuverture = $heureOuverture;

        return $this;
    }

    public function getHeureFermeture(): ?string
    {
        return $this->heureFermeture;
    }

    public function setHeureFermeture(string $heureFermeture): static
    {
        $this->heureFermeture = $heureFermeture;

        return $this;
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addPropertyConstraint('jour', new Assert\NotBlank());
        $metadata->addPropertyConstraint('jour', new Assert\Choice(
            choices : ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'],
            message : 'Le jour doit être un jour de la semaine valide.',
        ));
        $metadata->addPropertyConstraint('heureOuverture', new Assert\NotBlank());
        $metadata->addPropertyConstraint('heureFermeture', new Assert\NotBlank());
        $metadata->addPropertyConstraint('heureOuverture', new Assert\Regex(
            pattern: '/^(?:[01]\d|2[0-3])h[0-5]\d$/',
            message: 'L\'heure d\'ouverture doit être au format HHhMM (24 heures).'
        ));
        $metadata->addPropertyConstraint('heureFermeture', new Assert\Regex(
            pattern: '/^(?:[01]\d|2[0-3])h[0-5]\d$/',
            message: 'L\'heure de fermeture doit être au format HHhMM (24 heures).'
        ));
    }

    #[Assert\Callback]
        public function validateHeures(ExecutionContextInterface $context, $payload) {
            if ($this->heureOuverture >= $this->heureFermeture) {
                $context->buildViolation('L\'heure d\'ouverture doit être inférieure à l\'heure de fermeture.')
                    ->atPath('heureOuverture')  
                    ->addViolation();
            }
        }
}
