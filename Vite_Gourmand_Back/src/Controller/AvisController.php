<?php

namespace App\Controller;

use App\Entity\Avis;
use App\Entity\Utilisateur;
use App\Repository\AvisRepository;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/commande/{id}/avis', name: 'app_avis_')]
final class AvisController extends AbstractController
{
    public function __construct(
        private CommandeRepository $commandeRepository,
        private SerializerInterface $serializer,
        private EntityManagerInterface $manager,
        private AvisRepository $avis,
        private ValidatorInterface $validator,
    )
    {
    }
    
    #[Route(name:'new', methods:['POST'])]
        #[OA\Post(
        path:"/api/commande/{id}/avis",
        summary:"Ajouter un avis",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Ajouter uene note et une description à une commande",
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property:'note',
                        type:"string",
                        example:"10"
                    ),
                    new OA\Property(
                        property:'description',
                        type:"string",
                        example:"Ce menu est parfait de l'entrée au dessert !"
                    )
                ],
                type:'object'
            )
        ),

        responses: [
            new OA\Response(
                response:201,
                description:"Horaire créé avec succès",
                content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property:'note',
                        type:"string",
                        example:"10"
                    ),
                    new OA\Property(
                        property:'description',
                        type:"string",
                        example:"Ce menu est parfait de l'entrée au dessert !"
                    )
                    ],
                    type:"object"
                )
            ),
            new OA\Response(
                response:404,
                description:"Cette commande n'existe pas.",
            )
        ]
    )]

    public function new(int $id, Request $request, #[CurrentUser()] ?Utilisateur $utilisateur): Response {
        if (!$utilisateur) { //S'assurer que l'utilisateur est bien connecté
        return $this->json(['message' => 'Authentification requise.'], Response::HTTP_UNAUTHORIZED);
        }

        $commande = $this->commandeRepository->find($id);
        $avis = $this->serializer->deserialize($request->getContent(), Avis::class, 'json', [
            AbstractNormalizer::ATTRIBUTES => ['note', 'description'] // Bloque la modification de 'statut'
        ]
        );

        $errors = $this->validator->validate($avis);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $avis->setUtilisateur($utilisateur);
        $avis->setCommande($commande);
        $avis->setStatut("Votre avis est en attente de validation");

        //S'assurer que la commande existe bien
        if (!$commande) { //Vérifier que la commande existe bien
            return $this->json(['message' => 'Cette commande n\'existe pas.'], Response::HTTP_NOT_FOUND);
        }

        if ($commande->getUtilisateur() !== $utilisateur) {
            return $this->json(['message' => 'Vous n\'êtes pas à l\'origine de cette commande.'], Response::HTTP_FORBIDDEN); //Vérifier que l'utilisateur est bien celui qui a passé la commande
        }

        if(!in_array($commande->getStatut(), ["livré", 'en attente de retour du matériel', "terminée"])) {
            return $this->json(['message' => 'Votre commande n\'a pas encore été livrée.'], Response::HTTP_FORBIDDEN); //Vérifier que la commande a bien été livrée
        }

        $this->manager->persist($avis);
        $this->manager->flush();

        return $this->json($avis, Response::HTTP_CREATED);
    }

    #[Route('/{avisid}', name:'show', methods:['GET'])]
        #[OA\Get(
        path:"/api/commande/{id}/avis/{avisid}",
        summary:"Afficher un avis",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Afficher la note, la description et le menu d'un avis",
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property:'note',
                        type:"string",
                        example:"10"
                    ),
                    new OA\Property(
                        property:'description',
                        type:"string",
                        example:"Ce menu est parfait de l'entrée au dessert !"
                    ),
                    new OA\Property(
                        property:'menu',
                        type:"string",
                        example:"Noël"
                    )
                ],
                type:'object'
            )
        ),

        responses: [
            new OA\Response(
                response:201,
                description:"Avis affiché avec succès",
                content: new OA\JsonContent(
                properties: [
                        new OA\Property(
                            property:'jour',
                            type:"string",
                            example:"Lundi"
                        ),
                        new OA\Property(
                            property:'description',
                            type:"string",
                            example:"Ce menu est parfait de l'entrée au dessert !"
                        ),
                        new OA\Property(
                            property:'menu',
                            type:"string",
                            example:"Noël"
                        )
                    ],
                    type:"object"
                ),
            ),
            new OA\Response(
                response:404,
                description:"Aucun avis trouvé.",
            )
        ]
    )]

    public function show(int $avisid): Response {
        $avis = $this->avis->find($avisid);

        if(!$avis) {
            return $this->json(['message' => 'Aucun avis trouvé'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($avis, Response::HTTP_OK);
    }

    #[Route('/{avisid}', name:'edit', methods:['PATCH'])]        
        #[OA\Patch(
            path:"/api/commande/{id}/avis/{id}",
            summary:"Actualiser un avis",
            requestBody: new OA\RequestBody(
                required:true,
                description:"Actualiser la note, la description et le menu d'un avis",
                content: new OA\JsonContent(
                    properties: [
                            new OA\Property(
                                property:'id',
                                type:"int",
                                example:"1"
                            ),
                            new OA\Property(
                                property:'jour',
                                type:"string",
                                example:"Lundi"
                            ),
                        new OA\Property(
                            property:'description',
                            type:"string",
                            example:"Ce menu est parfait de l'entrée au dessert !"
                        ),
                        new OA\Property(
                            property:'menu',
                            type:"string",
                            example:"Noël"
                        )
                    ],
                    type:'object'
                )
            ),

            responses: [
                new OA\Response(
                    response:201,
                    description:"Avis actualisé avec succès",
                    content: new OA\JsonContent(
                    properties: [
                            new OA\Property(
                                property:'jour',
                                type:"string",
                                example:"Lundi"
                            ),
                            new OA\Property(
                                property:'description',
                                type:"string",
                                example:"Ce menu est parfait de l'entrée au dessert !"
                            ),
                            new OA\Property(
                                property:'menu',
                                type:"string",
                                example:"Noël"
                            )
                        ],
                        type:"object"
                    ),
                ),
                new OA\Response(
                    response:404,
                    description:"Aucun avis trouvé.",
                )
            ]
        )]
    
    public function edit(int $avisid, Request $request, #[CurrentUser] ?Utilisateur $utilisateur) {

        if (!$utilisateur) {
            return $this->json(['message' => 'Authentification requise.'], Response::HTTP_UNAUTHORIZED);
        }

        $avis = $this->avis->find($avisid);

        if(!$avis) {
            return $this->json(['message' => 'Aucun avis trouvé'], Response::HTTP_NOT_FOUND);
        }

        //Empêcher la modification d'un avis qui n'a pas été créé par l'utilisateur
        if($avis->getUtilisateur() !== $utilisateur) {
            return $this->json(['message' => "Accès refusé. Vous n'êtes pas l'auteur de cet avis."], Response::HTTP_FORBIDDEN);
        }

        $this->serializer->deserialize($request->getContent(), Avis::class, 'json', [
            AbstractNormalizer::OBJECT_TO_POPULATE=>$avis,
            AbstractNormalizer::ATTRIBUTES => ['note', 'description'] // Bloque la modification de 'statut'
            ]);

        $errors = $this->validator->validate($avis);
        if (count($errors) > 0) {
            return $this->json($errors, Response::HTTP_BAD_REQUEST);
        }

        $this->manager->flush();

        return $this->json($avis, Response::HTTP_OK);
    }

    #[Route('/{avisid}', name: 'delete', methods:['DELETE'])]
        #[OA\Delete(
        path:"/api/commande/{id}/avis/{id}",
        summary:"Supprimer un avis",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Supprimer l'avis d'une commande",
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property:'id',
                        type:"int",
                        example:"1"
                    )                ],
                type:'object'
            )
        ),

        responses: [
            new OA\Response(
                response:201,
                description:"Avis supprimé avec succès",
            ),
            new OA\Response(
                response:404,
                description:"Aucun avis trouvé.",
            )
        ]
    )]


    public function delete(int $avisid, #[CurrentUser] ?Utilisateur $utilisateur): Response 
    {

        if (!$utilisateur) {
            return $this->json(['message' => 'Authentification requise.'], Response::HTTP_UNAUTHORIZED);
        }
        
        $avis = $this->avis->find($avisid);
    
        if(!$avis) {
        return $this->json(['message' => 'Aucun avis trouvé'], Response::HTTP_NOT_FOUND);
        }


        //Vérifier que l'utilisateur a les droits de suppression de l'avis en cours de consultation
        if($avis->getUtilisateur() !== $utilisateur) {
            return $this->json(['message' => "Accès refusé. Vous n'êtes pas le créateur de cet avis."], Response::HTTP_FORBIDDEN);
        }
        
        $this->manager->remove($avis);
        $this->manager->flush();
        return $this->json(['message'=>'Avis supprimé avec succès'], Response::HTTP_OK);
    }
}
