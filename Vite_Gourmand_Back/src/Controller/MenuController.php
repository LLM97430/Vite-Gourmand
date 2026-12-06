<?php

namespace App\Controller;

use App\Entity\Menu;
use App\Repository\MenuRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA;

    #[Route('/api/menu', name: 'app_menu_')]
    final class MenuController extends AbstractController
    {
        public function __construct(
            private EntityManagerInterface $manager, 
            private MenuRepository $repository,
            private SerializerInterface $serializer,
            private UrlGeneratorInterface $urlGenerator,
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
            $menu = $this->serializer->deserialize($request->getContent(), Menu::class ,'json');

            $this->manager->persist($menu);
            $this->manager->flush();

            $responseData = $this->serializer->serialize($menu, 'json');
            $location = $this->urlGenerator->generate(
                'app_menu_show',
                ['id' => $menu->getId()],
                UrlGeneratorInterface::ABSOLUTE_URL,
            );

            return new JsonResponse($responseData, Response::HTTP_CREATED, ["Location" => $location], true);
            }

        #[Route('/{id]', name: 'show', methods: ['GET'])]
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

            if($menu) 
                {
                    $responseData = $this->serializer->serialize($menu, 'json');
                    return new JsonResponse($responseData, Response::HTTP_OK, [], true);
            }

            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
            }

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
            $menu = $this->repository->find($id);
            
            if($menu) 
                {
                $menu = $this->serializer->deserialize(
                    $request->getContent(),
                    Menu::class,
                    'json',
                    [AbstractNormalizer::OBJECT_TO_POPULATE => $menu]
                );

                $this->manager->flush();

                return new JsonResponse(null, Response::HTTP_NO_CONTENT);
            }

            return new JsonResponse(null, Response::HTTP_NOT_FOUND);
        }

        #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
                #[OA\Post(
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

            $this->manager->remove($menu);
            $this->manager->flush();

            return $this->json(['message' => "Ce menu a été supprimé"]);
        }
    }