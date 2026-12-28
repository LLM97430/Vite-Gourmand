<?php

namespace App\Entity;
use App\Repository\UtilisateurRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Mapping\ClassMetadata;

#[ORM\Entity(repositoryClass: UtilisateurRepository::class)]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
class Utilisateur implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(["commande:read"])]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups(['utilisateur:read', 'employe:read'])]
    protected ?string $email = null;

    /**
     * @var list<string> The user roles
     */
    #[ORM\Column]
    #[Groups(['employe:read'])]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column(length: 50)]
    #[Groups(['utilisateur:read', 'employe:read', 'avis:read', 'commande:read'])]
    private ?string $prenom = null;

    #[ORM\Column(length: 50)]
    #[Groups(['utilisateur:read', 'employe:read'])]
    private ?string $telephone = null;

    #[ORM\Column(length: 50)]
    #[Groups(['utilisateur:read', 'employe:read'])]
    private ?string $ville = null;

    #[ORM\Column(length: 50)]
    #[Groups(['utilisateur:read', 'employe:read'])]
    private ?string $pays = null;

    #[ORM\Column(length: 50)]
    #[Groups(['utilisateur:read', 'employe:read'])]
    private ?string $adressePostale = null;

    #[ORM\Column(length: 255)]
    private ?string $apiToken = null;

    public function __construct()
    {
        $this->apiToken=bin2hex(random_bytes(20));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

        public static function loadValidatorMetadata(ClassMetadata $metadata): void {
        $metadata->addConstraint(new UniqueEntity(
            message: 'Cet email est déjà utilisé.',
            fields: 'email',
        ));
        $metadata->addPropertyConstraint('email', new Assert\Email(
            message: 'Votre email n\'est pas valide.',
            groups: ['Default',],
        ));
        $metadata->addPropertyConstraint('email', new Assert\NotBlank(     
            message: 'Votre email ne peut pas être vide.',       
            groups: ['Default',],
        ));
        $metadata->addPropertyConstraint('email', new Assert\Length(
            min: 5,
            max: 50,
            minMessage: 'Votre email doit contenir au moins {{ limit }} caractères',
            maxMessage: 'Votre email ne peut pas être plus long que {{ limit }} caractères',
            groups: ['Default',],
        ));

        $metadata->addPropertyConstraint('password', new Assert\NotBlank(
            message: 'Votre mot de passe ne peut pas être vide.',
            groups: ['registration',],
        ));
        $metadata->addPropertyConstraint('password', new Assert\Length(
            groups: ['registration',],
            min: 10,
            max: 50,
            minMessage: 'Votre mot de passe doit contenir au moins {{ limit }} caractères',
            maxMessage: 'Votre mot de passe ne peut pas être plus long que {{ limit }} caractères',
        ));
        $metadata->addPropertyConstraint('password', new Assert\Regex(
            message: 'Votre mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial.',
            groups: ['registration',],
            pattern: '/^(?=.*\p{Lu})(?=.*\p{Ll})(?=.*[0-9])(?=.*[\p{P}\p{S}])/u',        
            ));    
        
        $metadata->addPropertyConstraint('prenom', new Assert\NotBlank(
            message: 'Votre prénom ne peut pas être vide.',
            groups: ['Default',],
        ));
        $metadata->addPropertyConstraint('prenom', new Assert\Length(
            groups: ['Default',],
            min: 1,
            max: 50,
            minMessage: 'Votre prénom doit contenir au moins {{ limit }} caractères',
            maxMessage: 'Votre prénom ne peut pas être plus long que {{ limit }} caractères',
        ));

        $metadata->addPropertyConstraint('telephone', new Assert\NotBlank(
            message: 'Votre numéro de téléphone ne peut pas être vide.',
            groups: ['Default',],
        ));
        $metadata->addPropertyConstraint('telephone', new Assert\Length(
            groups: ['Default',],
            min: 5,
            max: 16,
            minMessage: 'Votre numéro de téléphone doit contenir au moins {{ limit }} caractères',
            maxMessage: 'Votre numéro de téléphone ne peut pas être plus long que {{ limit }} caractères',
        ));
        $metadata->addPropertyConstraint('telephone', new Assert\Regex(
            message: 'Votre numéro de téléphone n\'est pas valide.',
            groups: ['Default',],
            pattern: '/^\+?[0-9]{1,15}\z/',
        ));    

        $metadata->addPropertyConstraint('ville', new Assert\NotBlank(
            message: 'Votre ville ne peut pas être vide.',
            groups: ['Default',],
        ));
        $metadata->addPropertyConstraint('ville', new Assert\Length(
            groups: ['Default',],
            min: 1,
            max: 50,
            minMessage: 'Votre ville doit contenir au moins {{ limit }} caractères',
            maxMessage: 'Votre ville ne peut pas être plus long que {{ limit }} caractères',
        ));

        $metadata->addPropertyConstraint('pays', new Assert\NotBlank(
            message: 'Votre pays ne peut pas être vide.',
            groups: ['Default',],
        ));
        $metadata->addPropertyConstraint('pays', new Assert\Length(
            groups: ['Default',],
            min: 1,
            max: 50,
            minMessage: 'Votre pays doit contenir au moins {{ limit }} caractères',
            maxMessage: 'Votre pays ne peut pas être plus long que {{ limit }} caractères',
        ));

        $metadata->addPropertyConstraint('adressePostale', new Assert\NotBlank(
            message: 'Votre adresse postale ne peut pas être vide.',
            groups: ['Default',],
        ));
        $metadata->addPropertyConstraint('adressePostale', new Assert\Length(
            groups: ['Default',],
            min: 5,
            max: 50,
            minMessage: 'Votre adresse postale doit contenir au moins {{ limit }} caractères',
            maxMessage: 'Votre adresse postale ne peut pas être plus long que {{ limit }} caractères',
        ));

        }

        

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);
        
        return $data;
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

    public function getTelephone(): ?string
    {
        return $this->telephone;
    }

    public function setTelephone(string $telephone): static
    {
        $this->telephone = $telephone;

        return $this;
    }

    public function getVille(): ?string
    {
        return $this->ville;
    }

    public function setVille(string $ville): static
    {
        $this->ville = $ville;

        return $this;
    }

    public function getPays(): ?string
    {
        return $this->pays;
    }

    public function setPays(string $pays): static
    {
        $this->pays = $pays;

        return $this;
    }

    public function getAdressePostale(): ?string
    {
        return $this->adressePostale;
    }

    public function setAdressePostale(string $adressePostale): static
    {
        $this->adressePostale = $adressePostale;

        return $this;
    }

    public function getApiToken(): ?string
    {
        return $this->apiToken;
    }

    public function setApiToken(string $apiToken): static
    {
        $this->apiToken = $apiToken;

        return $this;
    }

}
