<?php

namespace App\Entity;

use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use MessageFormatter;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;

use function PHPSTORM_META\type;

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

        public static function loadValidatorMetadata(ClassMetadata $metadata): void
    {
        $metadata->addPropertyConstraint('datePrestation', new Assert\NotBlank(
            message: "La date de la prestation doit être renseignée"
        ));
        
        $metadata->addPropertyConstraint('datePrestation', new Assert\GreaterThanOrEqual(
            value: 'tomorrow UTC',
            message: 'La prestation doit avoir lieue au minimum au lendemain de la commande.'));
        
        $metadata->addPropertyConstraint('heureLivraison', new Assert\NotBlank(
            message : "L'heure de livraison est obligatoire."
        ));

        $metadata->addPropertyConstraint('heureLivraison', new Assert\Type(
            type: 'string',
            message: "L'heure renseignée n'est pas au format requis.",
        ));
        
        $metadata->addPropertyConstraint('heureLivraison', new Assert\Time(
            message : "L'heure renseignée n'est pas au format requis.",
            withSeconds: false,
        ));
        
        $metadata->addPropertyConstraint('nombrePersonne', new Assert\NotBlank(
            message: "Le nombre d'invités est obligatoire."
        ));

        $metadata->addPropertyConstraint('nombrePersonne', new Assert\Type(
            type: 'integer',
            message: "Le nombre de personne renseigné doit être un caractère numérique.",
        ));
        
        $metadata->addPropertyConstraint('nombrePersonne', new Assert\GreaterThanOrEqual(
            value: 1,
            message: "Vous devez avoir au moins un invité."));

        $metadata->addPropertyConstraint('statut', new Assert\Type(
            type: 'string',
            message: "Le statut renseigné n'est pas au format attendu."
        ));

        $metadata->addPropertyConstraint('statut', new Assert\Choice(
            choices : [
                'en cours de traitement', 
                'accepté', 
                'en préparation', 
                'en cours de livraison', 
                'livré', 
                'en attente de retour du matériel', 
                'terminée',
                'annulée'
                ],
            message : "Le statut renseigné est incorrect."
        ));

        $metadata->addPropertyConstraint('pretMateriel', new Assert\NotNull(
            message: "Vous devez indiquer si du matériel est emprunté."
        ));

        $metadata->addPropertyConstraint('pretMateriel', new Assert\Type(
            type : "boolean",
            message: "Les valeurs attendues sont 'vrai' ou 'faux."
        ));


        $metadata->addPropertyConstraint('adressePrestation', new Assert\NotBlank(
            message: "Vous devez renseigner l'adresse de la prestation."
        ));

        $metadata->addPropertyConstraint('adressePrestation', new Assert\Type(
            type : "string",
            message: "Le format de l'adresse de la prestation est incorrect."
        ));

        $metadata->addPropertyConstraint('adressePrestation', new Assert\Length(
            max:255,
            maxMessage : "L'adresse de la prestation ne peut dépasser les 255 caractères.",
        ));

        $metadata->addPropertyConstraint('codePostalPrestation', new Assert\NotBlank(
            message: "Vous devez renseigner le code postal de la prestation."
        ));

        $metadata->addPropertyConstraint('codePostalPrestation', new Assert\Regex(
            pattern:'/^[0-9]{5}\z/',
            message: "Le code postal doit être composé de 5 chiffres.",
        ));

        $metadata->addPropertyConstraint('codePostalPrestation', new Assert\Type(
            type : "string",
            message: "Le format du code postal de la prestation est incorrect."
        ));

        $metadata->addPropertyConstraint('villePrestation', new Assert\NotBlank(
            message: "Vous devez renseigner la ville de la prestation."
        ));

        $metadata->addPropertyConstraint('villePrestation', new Assert\Length(
            max:100,
            maxMessage : "La ville de la prestation ne peut dépasser les 100 caractères.",
        ));


        $metadata->addPropertyConstraint('villePrestation', new Assert\Type(
            type : "string",
            message: "Le format de la ville de la prestation est incorrect."
        ));

        $metadata->addPropertyConstraint('paysPrestation', new Assert\NotBlank(
            message: "Vous devez renseigner le pays de la prestation."
        ));
        
        $metadata->addPropertyConstraint('paysPrestation', new Assert\Type(
            type : "string",
            message: "Le format du pays de la prestation est incorrect."
        ));

        $metadata->addPropertyConstraint('paysPrestation', new Assert\Choice(
            choices: ['france'],
            message: "La prestation doit avoir lieu en France",
        ));
    }
}
