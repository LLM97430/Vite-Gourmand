<?php

namespace App\Entity;

use App\Repository\MenuRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Mapping\ClassMetadata;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MenuRepository::class)]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["menu:read", "commande:read"])]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups(['menu:read', "avis:read", "commande:read"])]
    private ?string $titre = null;

    #[ORM\Column]
    #[Groups(['menu:read'])]
    private ?int $nombrePersonneMinimum = null;

    #[ORM\Column]
    #[Groups(['menu:read'])]
    private ?float $prixParPersonne = null;

    #[ORM\Column(length: 255)]
    #[Groups(['menu:read'])]
    private ?string $description = null;

    #[ORM\Column]
    #[Groups(['menu:read'])]
    private ?int $quantiteRestante = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['menu:read'])]
    private ?Regime $regime = null;

    /**
     * @var Collection<int, Plat>
     */
    #[ORM\ManyToMany(targetEntity: Plat::class)]
    #[Groups(['menu:read'])]
    private Collection $plat;

    #[ORM\ManyToOne(inversedBy: 'menus')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['menu:read'])]
    private ?Theme $theme = null;

    public function __construct()
    {
        $this->plat = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getNombrePersonneMinimum(): ?int
    {
        return $this->nombrePersonneMinimum;
    }

    public function setNombrePersonneMinimum(int $nombrePersonneMinimum): static
    {
        $this->nombrePersonneMinimum = $nombrePersonneMinimum;

        return $this;
    }

    public function getPrixParPersonne(): ?float
    {
        return $this->prixParPersonne;
    }

    public function setPrixParPersonne(float $prixParPersonne): static
    {
        $this->prixParPersonne = $prixParPersonne;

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

    public function getQuantiteRestante(): ?int
    {
        return $this->quantiteRestante;
    }

    public function setQuantiteRestante(int $quantiteRestante): static
    {
        $this->quantiteRestante = $quantiteRestante;

        return $this;
    }

    public function getRegime(): ?Regime
    {
        return $this->regime;
    }

    public function setRegime(?Regime $regime): static
    {
        $this->regime = $regime;

        return $this;
    }

    /**
     * @return Collection<int, Plat>
     */
    public function getPlat(): Collection
    {
        return $this->plat;
    }

    public function addPlat(Plat $plat): static
    {
        if (!$this->plat->contains($plat)) {
            $this->plat->add($plat);
        }

        return $this;
    }

    public function removePlat(Plat $plat): static
    {
        $this->plat->removeElement($plat);

        return $this;
    }

    public function getTheme(): ?Theme
    {
        return $this->theme;
    }

    public function setTheme(?Theme $theme): static
    {
        $this->theme = $theme;

        return $this;
    }

            public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addPropertyConstraint('titre', new Assert\NotBlank(
            message: "Le titre du menu doit être renseigné."
        ));

        $metadata->addPropertyConstraint('titre', new Assert\Type(
            type: 'string',
            message: "Le titre du menu n'est pas au format requis.",
        ));

        $metadata->addPropertyConstraint('titre', new Assert\Length(
            max:50,
            min:1,            
            minMessage : "Le titre du menu ne peut être vide.",
            maxMessage : "Le titre du menu ne peut dépasser les 50 caractères.",
        ));

        $metadata->addPropertyConstraint('nombrePersonneMinimum', new Assert\NotBlank(
            message: "Le nombre de personne minimum doit être renseigné."
        ));

        $metadata->addPropertyConstraint('nombrePersonneMinimum', new Assert\Type(
            type: 'int',
            message: "Le nombre de personne minimum n'est pas au format requis.",
        ));        

        $metadata->addPropertyConstraint('nombrePersonneMinimum', new Assert\GreaterThanOrEqual(
            value: 1,
            message: "Le nombre de personne doit être supérieur ou égal à 1."
        ));

        $metadata->addPropertyConstraint('prixParPersonne', new Assert\NotBlank(
            message: "Le prix par personne doit être renseigné."
        ));

        $metadata->addPropertyConstraint('prixParPersonne', new Assert\Type(
            type: 'float',
            message: "Le prix par personne n'est pas au format requis.",
        ));        

        $metadata->addPropertyConstraint('prixParPersonne', new Assert\GreaterThanOrEqual(
            value: 1,
            message: "Le prix par personne doit être supérieur ou égal à 1€."
        ));

        $metadata->addPropertyConstraint('description', new Assert\NotBlank(
            message: "La description du menu doit être renseignée."
        ));

        $metadata->addPropertyConstraint('description', new Assert\Type(
            type: 'string',
            message: "La description n'est pas au format requis.",
        ));

        $metadata->addPropertyConstraint('description', new Assert\Length(
            min: 1,
            max:255,
            minMessage : "La description du menu ne peut être vide.",
            maxMessage : "La description du menu ne peut dépasser les 255 caractères.",
        ));

        $metadata->addPropertyConstraint('quantiteRestante', new Assert\NotBlank(
            message: "La quantité restante du menu doit être renseignée."
        ));

        $metadata->addPropertyConstraint('quantiteRestante', new Assert\Type(
            type: 'int',
            message: "La quantité restante du menu n'est pas au format requis.",
        ));

        $metadata->addPropertyConstraint('quantiteRestante', new Assert\GreaterThanOrEqual(
            value: 0,
            message: "La quantité restante de menu doit être supérieur ou égal à 0."
        ));

        $metadata->addPropertyConstraint('regime', new Assert\NotNull(
            message: "Le régime du menu ne peut être nul."
        ));

        $metadata->addPropertyConstraint('theme', new Assert\NotNull(
            message: "Le theme du menu doit être renseignée."
        ));

        $metadata->addPropertyConstraint('plat', new Assert\Count(
            min:1,
            minMessage : "Au moins un plat doit être renseigné.",
        ));

        }
}
