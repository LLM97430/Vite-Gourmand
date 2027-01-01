<?php

namespace App\Controller;

use App\Entity\Menu;
use Psr\Log\LoggerInterface;
use App\Entity\Plat;
use App\Entity\Regime;
use App\Entity\Theme;
use App\Repository\CommandeRepository;
use App\Repository\MenuRepository;
use App\Repository\PlatRepository;
use App\Repository\RegimeRepository;
use App\Repository\ThemeRepository;
use App\Service\DenormalisationService;use App\Service\NormalisationService;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use JsonException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Throwable;

    #[Route('/api/menu', name: 'app_menu_')]
    final class MenuController extends AbstractController
    {
        public function __construct(
            private EntityManagerInterface $manager, 
            private MenuRepository $repository,
            private UrlGeneratorInterface $urlGenerator,
            private DenormalizerInterface $denormalizer,
            private DenormalisationService $denormaliser,
            private ValidatorInterface $validator,
            private RegimeRepository $regimeRepository,
            private ThemeRepository $themeRepository,
            private PlatRepository $platRepository,
            private CommandeRepository $commandeRepository,
            private LoggerInterface $logger,
            )
        {
        }

        #[Route(name: 'new', methods: ['POST'])]
        #[OA\Post(
            path: '/api/menu',
            summary: "Création des menus",
            requestBody: new OA\RequestBody(
                required: true,
                description: "Données du menu à renseigner en base de données",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "titre", 
                            type:"string",
                            example:"Noël"),
                        
                        new OA\Property(
                            property:"nombre de personne minimum",
                            type:"int",
                            example:"10"),
                            
                        new OA\Property(
                            property:"prix par personne",
                            type:"double",
                            example:"15,00"),
                            
                        new OA\Property(
                            property:"regime",
                            type:"string",
                            example:"Végétarien"),
                            
                        new OA\Property(
                            property:"description",
                            type:"string",
                            example:"Nos plats sont conçus pour illuminer vos fêtes et créer des souvenirs inoubliables."),
                            
                        new OA\Property(
                            property:"quantité restante",
                            type:"int",
                            example:"10"),
                    ],
                    type:'object'
                )
            ),

            responses: [
                new OA\Response(
                    response: 201,
                    description: "Menu créé avec succès",
                    content: new OA\JsonContent(
                        properties:[
                        new OA\Property(
                            property: "titre", 
                            type:"string",
                            example:"Noël"),
                        
                        new OA\Property(
                            property:"nombre de personne minimum",
                            type:"int",
                            example:"10"),
                            
                        new OA\Property(
                            property:"prix par personne",
                            type:"double",
                            example:"15,00"),
                            
                        new OA\Property(
                            property:"regime",
                            type:"string",
                            example:"Végétarien"),
                            
                        new OA\Property(
                            property:"description",
                            type:"string",
                            example:"Nos plats sont conçus pour illuminer vos fêtes et créer des souvenirs inoubliables."),
                            
                        new OA\Property(
                            property:"quantité restante",
                            type:"int",
                            example:"10"),
                            ],
                        type:   "object"
                    )
                )
            ]
        )]

        public function new(Request $request): Response
        {
            // Vérification de la complétude du champ de la requête
            if(trim($request->getContent()) === "") {
                return new JsonResponse("Le corps de la requête est obligatoire", Response::HTTP_BAD_REQUEST, [], false);
            }

            try {
                $data = json_decode($request->getContent(), true, 8, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST);
            } 

            if (
                !is_array($data) || 
                (!array_key_exists('regime', $data)) || 
                (!is_int($data['regime'])) || 
                $data['regime']<1 || 
                (!array_key_exists('plat', $data)) || 
                (!is_array($data['plat'])) || 
                empty($data['plat']) || 
                (!array_key_exists('theme', $data)) || 
                (!is_int($data['theme'])) || 
                $data['theme']<1
                ) {
            return new JsonResponse("Votre requête n'est pas au format attendu", Response::HTTP_BAD_REQUEST);
            }

            $regimeId = $data['regime'];
            $themeId = $data['theme'];
            $platId = $data['plat'];


            $regime = $this->regimeRepository->find($regimeId);
            $theme = $this->themeRepository->find($themeId);
            $plats = [];
            foreach($platId as $plat) {
                if(!is_int($plat) || $plat <1) {
                    return new JsonResponse("Le plat renseigné n'est pas au format attendu", Response::HTTP_BAD_REQUEST);
            }
            $currentPlat = $this->platRepository->find($plat);
            if($currentPlat === null) {
                return new JsonResponse("Le plat n'existe pas.", Response::HTTP_BAD_REQUEST);
            }
            array_push($plats, $currentPlat);
            };

            unset($data['regime']);
            unset($data['theme']);
            unset($data['plat']);

            // Vérification de l'existence en base des régime, plat et thème
            if(!$regime || !$theme) {
                return new JsonResponse("Les champs renseignés sont erronés", Response::HTTP_BAD_REQUEST);
            }

            //Dénormalisation des champs de la requête
            try {
                $menu = $this->denormalizer->denormalize(
                    $data,
                    Menu::class,
                    'json',
                    [
                        AbstractNormalizer::ATTRIBUTES => [
                            "titre",
                            "nombrePersonneMinimum",
                            "prixParPersonne",
                            "description",
                            "quantiteRestante",
                            "regime",
                            "plat",
                            "theme",                        
                        ],
                    AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
                    DenormalizerInterface::COLLECT_EXTRA_ATTRIBUTES_ERRORS => true,
                    DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
                    ]
                );
            } catch (PartialDenormalizationException $exception) {
            $violations = $this->denormaliser->denormaliserDonnees($exception);
            return $this->json($violations, Response::HTTP_BAD_REQUEST);
            }

            $menu->setRegime($regime);
            $menu->setTheme($theme);
            foreach($plats as $plat) {
                $menu->addPlat($plat);            
            }
            
            $violations = $this->validator->validate($menu);
            if (count($violations)>0) {
                return $this->json(
                    $violations,
                    Response::HTTP_BAD_REQUEST,
                );
            }


            $this->manager->persist($menu);
            $this->manager->flush();

            $location = $this->urlGenerator->generate(
                'app_menu_show',
                ['id' => $menu->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );

            return $this->json($menu, Response::HTTP_CREATED, ["Location" => $location], ['groups' => ['menu:read']]);
            }

        #[Route('/{id}', name: 'show', methods: ['GET'])]
        #[OA\Get(
            path: '/api/menu/{id}',
            summary: "Affichage des menus",
            requestBody: new OA\RequestBody(
                required: true,
                description: "Affichage du détail des menus",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "id", 
                            type:"int",
                            example:"1"),
                        
                        new OA\Property(
                            property: "titre", 
                            type:"string",
                            example:"Noël"),
                        
                        new OA\Property(
                            property:"nombre de personne minimum",
                            type:"int",
                            example:"10"),
                            
                        new OA\Property(
                            property:"prix par personne",
                            type:"double",
                            example:"15,00"),
                            
                        new OA\Property(
                            property:"regime",
                            type:"string",
                            example:"Végétarien"),
                            
                        new OA\Property(
                            property:"description",
                            type:"string",
                            example:"Nos plats sont conçus pour illuminer vos fêtes et créer des souvenirs inoubliables."),
                            
                        new OA\Property(
                            property:"quantité restante",
                            type:"int",
                            example:"10"),
                    ],
                    type:'object'
                )
            ),

            responses: [
                new OA\Response(
                    response: 201,
                    description: "Menu créé avec succès",
                    content: new OA\JsonContent(
                        properties:[
                        new OA\Property(
                            property: "titre", 
                            type:"string",
                            example:"Noël"),
                        
                        new OA\Property(
                            property:"nombre de personne minimum",
                            type:"int",
                            example:"10"),
                            
                        new OA\Property(
                            property:"prix par personne",
                            type:"double",
                            example:"15,00"),
                            
                        new OA\Property(
                            property:"regime",
                            type:"string",
                            example:"Végétarien"),
                            
                        new OA\Property(
                            property:"description",
                            type:"string",
                            example:"Nos plats sont conçus pour illuminer vos fêtes et créer des souvenirs inoubliables."),
                            
                        new OA\Property(
                            property:"quantité restante",
                            type:"int",
                            example:"10"),
                            ],
                        type:   "object"
                    )
                )
            ]
        )]

        public function show(int $id): Response
        {
            $menu = $this->repository->find($id);

            if(!$menu) 
                {
                    throw $this->createNotFoundException("Il n'y a pas de menu identifié {$id}");
            }

            return $this->json($menu, Response::HTTP_OK, [], ['groups' => ['menu:read']]);
            }

        //Route Permettant la modification d'un menu
        #[Route('/{id}', name: 'edit', methods: ['PATCH'])]
        #[OA\Patch(
            path: '/api/menu/{id}',
            summary: "Actualiser des menus",
            requestBody: new OA\RequestBody(
                required: true,
                description: "Actualisation des données du menu à renseigner en base de données",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "id", 
                            type:"int",
                            example:"1"),
                        
                        new OA\Property(
                            property: "titre", 
                            type:"string",
                            example:"Noël"),
                        
                        new OA\Property(
                            property:"nombre de personne minimum",
                            type:"int",
                            example:"10"),
                            
                        new OA\Property(
                            property:"prix par personne",
                            type:"double",
                            example:"15,00"),
                            
                        new OA\Property(
                            property:"regime",
                            type:"string",
                            example:"Végétarien"),
                            
                        new OA\Property(
                            property:"description",
                            type:"string",
                            example:"Nos plats sont conçus pour illuminer vos fêtes et créer des souvenirs inoubliables."),
                            
                        new OA\Property(
                            property:"quantité restante",
                            type:"int",
                            example:"10"),
                    ],
                    type:'object'
                )
            ),

            responses: [
                new OA\Response(
                    response: 201,
                    description: "Menu créé avec succès",
                    content: new OA\JsonContent(
                        properties:[
                        new OA\Property(
                            property: "titre", 
                            type:"string",
                            example:"Noël"),
                        
                        new OA\Property(
                            property:"nombre de personne minimum",
                            type:"int",
                            example:"10"),
                            
                        new OA\Property(
                            property:"prix par personne",
                            type:"double",
                            example:"15,00"),
                            
                        new OA\Property(
                            property:"regime",
                            type:"string",
                            example:"Végétarien"),
                            
                        new OA\Property(
                            property:"description",
                            type:"string",
                            example:"Nos plats sont conçus pour illuminer vos fêtes et créer des souvenirs inoubliables."),
                            
                        new OA\Property(
                            property:"quantité restante",
                            type:"int",
                            example:"10"),
                            ],
                        type:   "object"
                    )
                )
            ]
        )]

        public function edit(int $id, Request $request): Response
        {
            // Vérification de la complétude du champ de la requête
            if(trim($request->getContent()) === "") {
                return new JsonResponse("Le corps de la requête est obligatoire", Response::HTTP_BAD_REQUEST, [], false);
            }

            try {
                $data = json_decode($request->getContent(), true, 8, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST);
            } 

            if (!is_array($data) || empty($data)) {
                return new JsonResponse("Votre requête n'est pas au format attendu", Response::HTTP_BAD_REQUEST);
            }
    
            // Erreur en cas de menu non identifié
            $menu = $this->repository->find($id);            
            if(!$menu) {
                throw $this->createNotFoundException("Il n'y a pas de menu identifié {$id}");
            }

            try{
                $this->manager->getConnection()->beginTransaction();
                $this->manager->refresh($menu, LockMode::PESSIMISTIC_WRITE);

                // Modification du régime s'il est présent dans la requête
                if(array_key_exists('regime', $data)) {
                    if( 
                        (!is_int($data['regime'])) || 
                        ($data['regime'] < 1)
                        ) {
                        if ($this->manager->getConnection()->isTransactionActive()) {
                            $this->manager->getConnection()->rollBack();
                        }
                        return new JsonResponse("Votre requête n'est pas au format attendu", Response::HTTP_BAD_REQUEST);
                    }
                    $regimeId = $data['regime'];
                    $regime = $this->regimeRepository->find($regimeId);
                    if(!$regime) {
                        if ($this->manager->getConnection()->isTransactionActive()) {
                            $this->manager->getConnection()->rollBack();
                        }
                        return new JsonResponse("Il n'y a pas de régime identifié.", Response::HTTP_BAD_REQUEST);
                    }
                    unset($data['regime']);
                    $menu->setRegime($regime);
                }

                // Modification du thème s'il est présent dans la requête
                if(array_key_exists('theme', $data)) {
                    if( 
                        (!is_int($data['theme'])) || 
                        ($data['theme'] < 1)
                        ) {
                        if ($this->manager->getConnection()->isTransactionActive()) {
                            $this->manager->getConnection()->rollBack();
                        }
                        return new JsonResponse("Votre thème n'est pas au format attendu", Response::HTTP_BAD_REQUEST);
                    }
                    $themeId = $data['theme'];
                    $theme = $this->themeRepository->find($themeId);
                    if(!$theme) {
                        if ($this->manager->getConnection()->isTransactionActive()) {
                            $this->manager->getConnection()->rollBack();
                        }
                        return new JsonResponse("Le thème n'existe pas.", Response::HTTP_BAD_REQUEST);
                    }
                    unset($data['theme']);
                    $menu->setTheme($theme);
                }

                // Modification du plat s'il est présent dans la requête
                if(array_key_exists('plat', $data)) {
                    if(
                        !is_array($data['plat']) ||
                        empty($data['plat'])
                    ) {
                        if ($this->manager->getConnection()->isTransactionActive()) {
                            $this->manager->getConnection()->rollBack();
                        }
                        return new JsonResponse("Votre plat n'est pas renseigné", Response::HTTP_BAD_REQUEST);
                    }
                    $platId = $data['plat'];
                    $plats = [];
                    foreach($platId as $plat) {
                        if(!is_int($plat) || $plat <1) {
                            if ($this->manager->getConnection()->isTransactionActive()) {
                                $this->manager->getConnection()->rollBack();
                            }
                            return new JsonResponse("Le plat renseigné n'est pas au format attendu", Response::HTTP_BAD_REQUEST);
                    }
                    $currentPlat = $this->platRepository->find($plat);
                    if($currentPlat === null) {
                        if ($this->manager->getConnection()->isTransactionActive()) {
                            $this->manager->getConnection()->rollBack();
                        }
                        return new JsonResponse("Le plat n'existe pas.", Response::HTTP_BAD_REQUEST);
                    }
                    array_push($plats, $currentPlat);
                    };
                    foreach($menu->getPlat() as $ancienPlat) {
                        $menu->removePlat($ancienPlat);
                    }
                    foreach($plats as $nouveauPlat) {
                        $menu->addPlat($nouveauPlat);
                    }
                    unset($data['plat']);
                }

                try {
                    $menu = $this->denormalizer->denormalize(
                        $data,
                        Menu::class,
                        'json',
                        [
                            AbstractNormalizer::ATTRIBUTES => [
                                "titre",
                                "nombrePersonneMinimum",
                                "prixParPersonne",
                                "description",
                                "quantiteRestante",
                                "regime",       
                                "plat",
                                "theme",                 
                            ],
                        AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
                        DenormalizerInterface::COLLECT_EXTRA_ATTRIBUTES_ERRORS => true,
                        DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
                        AbstractNormalizer::OBJECT_TO_POPULATE => $menu
                        ]
                    );
                } catch (PartialDenormalizationException $exception) {
                    if ($this->manager->getConnection()->isTransactionActive()) {
                        $this->manager->getConnection()->rollBack();
                    }
                    $violations = $this->denormaliser->denormaliserDonnees($exception);
                    return $this->json($violations, Response::HTTP_BAD_REQUEST);
                }

                $violations = $this->validator->validate($menu);
                if (count($violations)>0) {
                    if ($this->manager->getConnection()->isTransactionActive()) {
                        $this->manager->getConnection()->rollBack();
                    }
                    return $this->json(
                        $violations,
                        Response::HTTP_BAD_REQUEST,
                    );
                }

                $this->manager->persist($menu);
                $this->manager->flush();
                $this->manager->getConnection()->commit();
                } catch (Throwable $exception) {
                    if ($this->manager->getConnection()->isTransactionActive()) {
                        $this->manager->getConnection()->rollBack();
                    }
                    $this->logger->error("Échec de la modification d'un menu", [
                    "Type d'erreur" => '500 error', 
                    "Message" => "Échec de la modification d'un menu", 
                    "menu concerné" => $id,
                    "exception" => $exception
                    ]);
                    return new JsonResponse("Malheureusement, votre menu n'a pas pu être modifiée.", Response::HTTP_INTERNAL_SERVER_ERROR, [], false);
                }

            return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        }

        // Route permettant la suppression d'un menu
        #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
                #[OA\Delete(
            path: '/api/menu',
            summary: "Affichage des menus",
            requestBody: new OA\RequestBody(
                required: true,
                description: "Données du menu à renseigner en base de données",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: "id", 
                            type:"int",
                            example:"1"),
                    ],
                    type:'object'
                )
            ),

            responses: [
                new OA\Response(
                    response: 201,
                    description: "Menu supprimé avec succès",
                    content: new OA\JsonContent(
                        type:   "string"
                    )
                )
            ]
        )]

        public function delete(int $id): Response
        {
            $menu = $this->repository->find($id);

            if(!$menu) 
                {
                throw $this->createNotFoundException("Il n'y a pas de menu identifié {$id}");
            }

            try{
                $this->manager->getConnection()->beginTransaction();
                $this->manager->refresh($menu, LockMode::PESSIMISTIC_WRITE);
                if($this->commandeRepository->count(['menu' => $menu])  > 0) {
                    if ($this->manager->getConnection()->isTransactionActive()) {
                        $this->manager->getConnection()->rollBack();
                    }
                    return new JsonResponse("Il est impossible de supprimer un menu auquel une commande existante est associée.", Response::HTTP_CONFLICT);
            }

            $this->manager->remove($menu);
            $this->manager->flush();
            $this->manager->getConnection()->commit();

        } catch (Throwable $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            $this->logger->error("Échec de la suppression d'un menu", [
            "Type d'erreur" => '500 error', 
            "Message" => "Échec de la suppression d'un menu", 
            "menu concerné" => $id,
            "exception" => $exception
            ]);
            return new JsonResponse("Malheureusement, votre menu n'a pas pu être supprimé.", Response::HTTP_INTERNAL_SERVER_ERROR, [], false);
        }

            return $this->json(['message' => "Ce menu a été supprimé"]);
        }
    }