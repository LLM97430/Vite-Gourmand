<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Entity\Horaire;
use App\Entity\Commande;
use App\Entity\Plat;
use App\Repository\CommandeRepository;
use App\Entity\Utilisateur;
use App\Repository\HoraireRepository;
use App\Repository\MenuRepository;
use App\Repository\PlatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Nelmio\ApiDocBundle\Attribute\Model;

#[Route('/api/account', name: 'app_security_')]
final class SecurityController extends AbstractController {
    public function __construct(
        private SerializerInterface $serializer,
        private EntityManagerInterface $manager,
        private ValidatorInterface $validator,
    )
    {
    }

    #[Route('/registration', name: 'app_registration_', methods:['POST'])]
        #[OA\Post(
            path: '/api/account/registration',
            summary: "Inscription d'un nouvel utilisateur",
            requestBody: new OA\RequestBody(
                required: true,
                description: "Données de l'utilisateur à inscrire",
                content: new OA\JsonContent(
                    required: ['email', 'password', 'prenom', 'telephone', 'ville', 'pays', 'adressePostale'],
                    properties: [
                        new OA\Property(
                            property: "email", 
                            type:"string",
                            minLength: 5,
                            maxLength: 50,
                            format: 'email',
                            example:"adresse@mail.com"),
                        
                        new OA\Property(
                            property:"password",
                            type:"string",
                            minLength: 10,
                            maxLength: 50,
                            description: 'Le mot de passe doit contenir entre 10 et 50 caractères dont au moins une majuscule, une minuscule, un chiffre et un caractère spécial.',
                            example:"M0!d3p45sE"),
                            
                        new OA\Property(
                            property:"prenom",
                            type:"string",
                            minLength: 1,
                            maxLength: 50,
                            example:"Jean"),
                            
                        new OA\Property(
                            property:"telephone",
                            type:"string",
                            minLength: 5,
                            maxLength: 16,
                            pattern: '^\+?[0-9]{1,15}$',
                            example:"0601020304"),
                            
                        new OA\Property(
                            property:"ville",
                            type:"string",
                            minLength: 1,
                            maxLength: 50,
                            example:"Paris"),
                            
                        new OA\Property(
                            property:"pays",
                            type:"string",
                            minLength: 1,
                            maxLength: 50,
                            example:"France"),
                            
                        new OA\Property(
                            property:"adressePostale",
                            type:"string",
                            minLength: 5,
                            maxLength: 50,
                            example:"1 rue de la République")        
                    ],
                    type:'object'
                )
            ),

            responses: [
                new OA\Response(
                    response: 201,
                    description: "Utilisateur inscrit avec succès",
                    content: new OA\JsonContent(
                        properties:[
                            new OA\Property(
                                property:"utilisateur",
                                type:"string",
                                example:"adresse@mail.com"),
                            new OA\Property(
                                property:"roles",
                                type:'array',
                                items: new OA\Items(
                                    type: "string",
                                ),
                                example: ['ROLE_USER']),
                        ],
                        type:   "object"
                    )
                ),
                new OA\Response(
                    response:400,
                    description:"Données invalides : Les champs renseignés ne sont pas au format requis.",
                ),

            ]
        )]


    public function register(Request $request, UserPasswordHasherInterface $passwordHascher): Response {
        $utilisateur = $this->serializer->deserialize(
            $request->getContent(), 
            Utilisateur::class, 
            'json',
            [
                AbstractNormalizer::ATTRIBUTES => ['email', 'password', 'prenom', 'telephone', 'ville', 'pays', 'adressePostale']
            ]);

            $errors = $this->validator->validate($utilisateur, null, ['registration', 'Default']);

            if(count($errors) > 0) {
                $errorsArray = [];
                foreach($errors as $error) {
                    $errorsArray[$error->getPropertyPath()][] = $error->getMessage();
                }

            return new JsonResponse($errorsArray, Response::HTTP_BAD_REQUEST);
        }


            $haschedPassword = $passwordHascher->hashPassword(
            $utilisateur,
            $utilisateur->getPassword()
        );

        $utilisateur->setPassword($haschedPassword);
        $utilisateur->setRoles(['ROLE_USER']);

        $this->manager->persist($utilisateur);
        $this->manager->flush();

        return new JsonResponse(
            [
                'utilisateur' => $utilisateur->getUserIdentifier(), 
                'roles'=>$utilisateur->getRoles()
                ],
            Response::HTTP_CREATED,
        ); 
    }

    #[Route('/login', name: 'app_login_', methods:['POST'])]
        #[OA\Post(
            path:"/api/account/login",
            summary:"Connexion d'un utilisateur",
            requestBody: new OA\RequestBody(
                required:true,
                description:"Données nécessaires pour la connexion",
                content: new OA\JsonContent(
                    required:['email', 'password'],
                    properties: [
                        new OA\Property(
                            property:'email',
                            type:"string",
                            example:"mail@adresse.com"
                        ),
                        new OA\Property(
                            property:'password',
                            type:"string",
                            example:"M0!d3p45sE"
                        )
                    ],
                    type:'object'
                )
            ),

            responses: [
                new OA\Response(
                    response:200,
                    description:"Utilisateur connecté avec succès",
                    content: new OA\JsonContent(
                        properties:[
                            new OA\Property(
                                property:"utilisateur",
                                type:"string",
                                example:"adresse@mail.com",
                            ),
                            new OA\Property(
                                property:"roles",
                                type:'array',
                                items: new OA\Items(
                                    type: "string",
                                ),
                                example: ['ROLE_USER'],
                                ),
                            new OA\Property(
                                property:"apiToken",
                                type:'string',
                                example:'a1b2c3d4e5f678901234567890abcdef12345678',
                                ),
                            ],
                        type:"object"
                    )
                ),
                new OA\Response(
                    response:401,
                    description:"Non autorisé : vous devez être authentifié pour accéder à cette ressource.",
                )
            ]
        )]

    public function login(#[CurrentUser] ?Utilisateur $utilisateur): JsonResponse {
        if (null === $utilisateur) {
            return new JsonResponse(
                ['message' => 'Missing credentials'], 
                Response::HTTP_UNAUTHORIZED,
);
        }

        $utilisateur->setApiToken((bin2hex(random_bytes(20))));
        $this->manager->flush();

        return new JsonResponse(
            [
                'utilisateur' => $utilisateur->getUserIdentifier(), 
                'roles' => $utilisateur->getRoles(),
                'apiToken' => $utilisateur->getApiToken(),
            ],
            Response::HTTP_OK,
        ); 
    }

    #[Route('/me', name: 'app_me_', methods:['GET'])]
        #[OA\Get(
            path:"/api/account/me",
            summary:"Afficher le profil de l'utilisateur connecté",
            responses: [
                new OA\Response(
                    response:200,
                    description:"Profil de l'utilisateur connecté",
                    content: new OA\JsonContent(
                        properties:[
                            new OA\Property(
                                property:"utilisateur",
                                ref: new Model(
                                    type: Utilisateur::class,
                                    groups: ['utilisateur:read']
                                )
                            ),
                            new OA\Property(
                                property:"commandes",
                                type: 'array',
                                items: new OA\Items(
                                    ref: new Model(
                                        type: Commande::class,
                                        groups: ['commande:read']
                                    )
                                )
                            ),
                        ],
                        type:'object'
                    )
                ),
                new OA\Response(
                    response:401,
                    description:"Non autorisé : vous devez être authentifié pour accéder à cette ressource.",
                ),
            ]
        )]

    public function me(#[CurrentUser] ? Utilisateur $utilisateur, CommandeRepository $commandeRepository): Response {
        if (null === $utilisateur) {
            return new jsonResponse(
                ['message'=>'Non authentifié'], 
            Response::HTTP_UNAUTHORIZED
            );
        }
 

        return $this->json(
            
            ['utilisateur'=>$utilisateur,
            'commandes'=>$commandeRepository->findBy(['utilisateur'=>$utilisateur])
            ],
            Response::HTTP_OK,
            [],
            ['groups'=>['utilisateur:read', 'commande:read']]
        );
    }

    #[Route('/employe', name: 'app_employe_', methods:['GET'])]
        #[OA\Get(
            path:"/api/account/employe",
            summary:"Afficher le profil de l'employé connecté",
            responses: [
                new OA\Response(
                    response:200,
                    description:"Profil de l'employé connecté",
                    content: new OA\JsonContent(
                        properties:[
                            new OA\Property(
                                property:"utilisateur",
                                ref: new Model(
                                    type: Utilisateur::class,
                                    groups: ['employe:read']
                                )
                            ),
                            new OA\Property(
                                property:"menus",
                                type: 'array',
                                items: new OA\Items(
                                    ref: new Model(
                                        type: Menu::class,
                                        groups: ['menu:read']
                                    )
                                )
                            ),
                            new OA\Property(
                                property:"plats",
                                type: 'array',
                                items: new OA\Items(
                                    ref: new Model(
                                        type: Plat::class,
                                        groups: ['plat:read']
                                    )
                                )
                            ),
                            new OA\Property(
                                property:"horaires",
                                type:'array',
                                items: new OA\Items(
                                    ref: new Model(
                                        type: Horaire::class,
                                        groups: ['horaire:read']
                                    )
                                )
                            ),
                            new OA\Property(
                                property:"commandes",
                                type:'array',
                                items: new OA\Items(
                                    ref: new Model(
                                        type: Commande::class,
                                        groups: ['commande:read']
                                    )
                                )
                            ),
                        ],
                        type:'object'
                    )
                ),
                new OA\Response(
                    response:401,
                    description:"Non autorisé : vous devez être authentifié pour accéder à cette ressource.",
                ),
                new OA\Response(
                    response:403,
                    description:"Accès refusé : vous n'avez pas les droits nécessaires pour accéder à cette ressource.",
                )
            ]
        )]

    public function employe(#[CurrentUser] ? Utilisateur $utilisateur, MenuRepository $menusRepository, PlatRepository $platsRepository, HoraireRepository $horairesRepository, CommandeRepository $commandesRepository): Response{
        if (null === $utilisateur) {
            return new jsonResponse(
                ['message'=>'Non authentifié'], 
                Response::HTTP_UNAUTHORIZED
                );
        }

        if(!in_array('ROLE_EMPLOYE', $utilisateur->getRoles()) && !in_array('ROLE_ADMIN', $utilisateur->getRoles())) {
            return new jsonResponse(
                ['message'=>'Accès refusé : vous n\'avez pas les droits nécessaires pour accéder à cette ressource.'], 
                Response::HTTP_FORBIDDEN
                );
        }

        return $this->json(

            ['utilisateur'=>$utilisateur,
            'menus'=>$menusRepository->findAll(),
            'plats'=>$platsRepository->findAll(),
            'horaires'=>$horairesRepository->findAll(),
            'commandes'=>$commandesRepository->findAll()
            ],
            Response::HTTP_OK,
            [],
            ['groups' => ['employe:read', 'commande:read', 'menu:read', 'plat:read', 'horaire:read']]
        );
    }
}