<?php

namespace App\Entity;

use App\Repository\PlatRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Constraints as Assert;


#[ORM\Entity(repositoryClass: PlatRepository::class)]
class Plat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups(['plat:read', 'menu:read'])]
    private ?string $titrePlat = null;

    #[ORM\Column(type: Types::BLOB)]
    #[Groups(['plat:read'])]
    private mixed $photo = null;

    /**
     * @var Collection<int, Allergene>
     */
    #[ORM\ManyToMany(targetEntity: Allergene::class, inversedBy: 'plats')]
    #[Groups(['plat:read', 'menu:read'])]
    private Collection $allergene;

    public function __construct()
    {
        $this->allergene = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitrePlat(): ?string
    {
        return $this->titrePlat;
    }

    public function setTitrePlat(string $titrePlat): static
    {
        $this->titrePlat = $titrePlat;

        return $this;
    }

    public function getPhoto(): ?string
    {
        if(is_resource($this->photo)) {
            return stream_get_contents($this->photo);
        }
        return $this->photo;
    }

    public function setPhoto(mixed $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    /**
     * @return Collection<int, Allergene>
     */
    public function getAllergene(): Collection
    {
        return $this->allergene;
    }

    public function addAllergene(Allergene $allergene): static
    {
        if (!$this->allergene->contains($allergene)) {
            $this->allergene->add($allergene);
        }

        return $this;
    }

    public function removeAllergene(Allergene $allergene): static
    {
        $this->allergene->removeElement($allergene);

        return $this;
    }

    public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addPropertyConstraint('titrePlat', new Assert\NotBlank(
            message: "Le titre du plat doit être renseigné."
        ));

        $metadata->addPropertyConstraint('titrePlat', new Assert\Type(
            type: 'string',
            message: "Le titre du plat n'est pas au format requis.",
        ));

        $metadata->addPropertyConstraint('titrePlat', new Assert\Length(
            max:50,
            min:1,            
            minMessage : "Le titre du plat ne peut être vide.",
            maxMessage : "Le titre du plat ne peut dépasser les 50 caractères.",
        ));


        $metadata->addPropertyConstraint('photo', new Assert\NotBlank(
            message: "Le titre du plat doit être renseigné."
        ));

        $metadata->addPropertyConstraint('allergene', new Assert\NotNull(
            message: "Le theme du plat doit être renseigné."
        ));

    }
}
