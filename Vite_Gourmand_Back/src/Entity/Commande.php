<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?int $numeroCommande = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['commande:read'])]
    private ?\DateTime $dateCommande = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Groups(['commande:read'])]
    private ?\DateTime $datePrestation = null;

    #[ORM\Column(length: 50)]
    #[Groups(['commande:read'])]
    private ?string $heureLivraison = null;

    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?float $prixMenu = null;

    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?int $nombrePersonne = null;

    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?float $prixLivraison = null;

    #[ORM\Column(length: 50)]
    #[Groups(['commande:read'])]
    private ?string $statut = null;

    #[ORM\Column]
    #[Groups(['commande:read'])]
    private ?bool $pretMateriel = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['commande:read'])]
    private ?bool $restitutionMateriel = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['avis:read', 'commande:read'])]
    private ?Menu $menu = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['commande:read'])]
    private ?Utilisateur $utilisateur = null;

    /**
     * @var Collection<int, Avis>
     */
    #[ORM\OneToMany(targetEntity: Avis::class, mappedBy: 'commande')]
    private Collection $avis;

    #[ORM\Column(length: 255)]
    #[Groups(['commande:read'])]
    private ?string $adressePrestation = null;

    #[ORM\Column(length: 10)]
    #[Groups(['commande:read'])]
    private ?string $codePostalPrestation = null;

    #[ORM\Column(length: 100)]
    #[Groups(['commande:read'])]
    private ?string $villePrestation = null;

    #[ORM\Column(length: 100)]
    #[Groups(['commande:read'])]
    private ?string $paysPrestation = null;

    public function __construct()
    {
        $this->avis = new ArrayCollection();
    }

    public function getNumeroCommande(): ?int
    {
        return $this->numeroCommande;
    }

    public function getDateCommande(): ?\DateTime
    {
        return $this->dateCommande;
    }

    public function setDateCommande(\DateTime $dateCommande): static
    {
        $this->dateCommande = $dateCommande;

        return $this;
    }

    public function getDatePrestation(): ?\DateTime
    {
        return $this->datePrestation;
    }

    public function setDatePrestation(\DateTime $datePrestation): static
    {
        $this->datePrestation = $datePrestation;

        return $this;
    }

    public function getHeureLivraison(): ?string
    {
        return $this->heureLivraison;
    }

    public function setHeureLivraison(string $heureLivraison): static
    {
        $this->heureLivraison = $heureLivraison;

        return $this;
    }

    public function getPrixMenu(): ?float
    {
        return $this->prixMenu;
    }

    public function setPrixMenu(float $prixMenu): static
    {
        $this->prixMenu = $prixMenu;

        return $this;
    }

    public function getNombrePersonne(): ?int
    {
        return $this->nombrePersonne;
    }

    public function setNombrePersonne(int $nombrePersonne): static
    {
        $this->nombrePersonne = $nombrePersonne;

        return $this;
    }

    public function getPrixLivraison(): ?float
    {
        return $this->prixLivraison;
    }

    public function setPrixLivraison(float $prixLivraison): static
    {
        $this->prixLivraison = $prixLivraison;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function isPretMateriel(): ?bool
    {
        return $this->pretMateriel;
    }

    public function setPretMateriel(bool $pretMateriel): static
    {
        $this->pretMateriel = $pretMateriel;

        return $this;
    }

    public function isRestitutionMateriel(): ?bool
    {
        return $this->restitutionMateriel;
    }

    public function setRestitutionMateriel(?bool $restitutionMateriel): static
    {
        $this->restitutionMateriel = $restitutionMateriel;

        return $this;
    }

    public function getMenu(): ?Menu
    {
        return $this->menu;
    }

    public function setMenu(?Menu $menu): static
    {
        $this->menu = $menu;

        return $this;
    }

    public function getUtilisateur(): ?Utilisateur
    {
        return $this->utilisateur;
    }

    public function setUtilisateur(?Utilisateur $utilisateur): static
    {
        $this->utilisateur = $utilisateur;

        return $this;
    }

    /**
     * @return Collection<int, Avis>
     */
    public function getAvis(): Collection
    {
        return $this->avis;
    }

    public function addAvi(Avis $avi): static
    {
        if (!$this->avis->contains($avi)) {
            $this->avis->add($avi);
            $avi->setCommande($this);
        }

        return $this;
    }

    public function removeAvi(Avis $avi): static
    {
        if ($this->avis->removeElement($avi)) {
            // set the owning side to null (unless already changed)
            if ($avi->getCommande() === $this) {
                $avi->setCommande(null);
            }
        }

        return $this;
    }

    public function getAdressePrestation(): ?string
    {
        return $this->adressePrestation;
    }

    public function setAdressePrestation(string $adressePrestation): static
    {
        $this->adressePrestation = $adressePrestation;

        return $this;
    }

    public function getCodePostalPrestation(): ?string
    {
        return $this->codePostalPrestation;
    }

    public function setCodePostalPrestation(string $codePostalPrestation): static
    {
        $this->codePostalPrestation = $codePostalPrestation;

        return $this;
    }

    public function getVillePrestation(): ?string
    {
        return $this->villePrestation;
    }

    public function setVillePrestation(string $villePrestation): static
    {
        $this->villePrestation = $villePrestation;

        return $this;
    }

    public function getPaysPrestation(): ?string
    {
        return $this->paysPrestation;
    }

    public function setPaysPrestation(string $paysPrestation): static
    {
        $this->paysPrestation = $paysPrestation;

        return $this;
    }
}
