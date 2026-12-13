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
    

    #[Route('/api/commande/{id}/avis', name:'app_avis_new', methods:['POST'])]
        #[OA\Post(
        path:"/api/commande/{id}/avis",
        summary:"Ajouter un avis",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Ajouter une note et une description à une commande",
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
                description:"Avis créé avec succès",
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
        $commande = $this->commandeRepository->find($id);

        if (!$utilisateur) { //S'assurer que l'utilisateur est bien connecté
        return $this->json(['message' => 'Authentification requise.'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$commande) { //Vérifier que la commande existe bien
            return $this->json(['message' => 'Cette commande n\'existe pas.'], Response::HTTP_NOT_FOUND);
        }

        if ($commande->getUtilisateur() !== $utilisateur) {
            return $this->json(['message' => 'Vous n\'êtes pas à l\'origine de cette commande.'], Response::HTTP_FORBIDDEN); //Vérifier que l'utilisateur est bien celui qui a passé la commande
        }

        if(!in_array($commande->getStatut(), ["livré", 'en attente de retour du matériel', "terminée"])) {
            return $this->json(['message' => 'Votre commande n\'a pas encore été livrée.'], Response::HTTP_FORBIDDEN); //Vérifier que la commande a bien été livrée
        }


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


        $this->manager->persist($avis);
        $this->manager->flush();

        return $this->json($avis, Response::HTTP_CREATED, [], ['groups' => ['avis:read']]);
    }

    #[Route('/api/commande/{id}/avis/{avisid}', name:'app_avis_show', methods:['GET'])]
        #[OA\Get(
        path:"/api/commande/{id}/avis/{avisid}",
        summary:"Afficher un avis",

        responses: [
            new OA\Response(
                response:200,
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

    public function show(int $id, int $avisid): Response {
    $avis = $this->avis->find($avisid);

        if(!$avis || $avis->getCommande()?->getNumeroCommande() !== $id) {
            return $this->json(['message' => 'Aucun avis trouvé'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(
            $avis, 
            Response::HTTP_OK, 
            [], 
            ['groups' => ['avis:read']]
        );
    }

    #[Route('/api/commande/{id}/avis/{avisid}', name:'app_avis_edit', methods:['PATCH'])]        
        #[OA\Patch(
            path:"/api/commande/{id}/avis/{avisid}",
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
    
    public function edit(int $id,int $avisid, Request $request, #[CurrentUser] ?Utilisateur $utilisateur) {

        if (!$utilisateur) {
            return $this->json(['message' => 'Authentification requise.'], Response::HTTP_UNAUTHORIZED);
        }

        $avis = $this->avis->find($avisid);

        if(!$avis || $avis->getCommande()?->getNumeroCommande() !== $id) {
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

        return $this->json(
            $avis, 
            Response::HTTP_OK, 
            [], 
            ['groups' => ['avis:read']]
        );
    }

    #[Route('/api/commande/{id}/avis/{avisid}', name: 'app_avis_delete', methods:['DELETE'])]
        #[OA\Delete(
        path:"/api/commande/{id}/avis/{avisid}",
        summary:"Supprimer un avis",

        responses: [
            new OA\Response(
                response:200,
                description:"Avis supprimé avec succès",
            ),
            new OA\Response(
                response:404,
                description:"Aucun avis trouvé.",
            )
        ]
    )]


    public function delete(int $id, int $avisid, #[CurrentUser] ?Utilisateur $utilisateur): Response {

        if (!$utilisateur) {
            return $this->json(['message' => 'Authentification requise.'], Response::HTTP_UNAUTHORIZED);
        }
        
        $avis = $this->avis->find($avisid);
    
        if(!$avis || $avis->getCommande()?->getNumeroCommande() !== $id) {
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


    #[Route('/api/avis', name:'app_avis_list', methods:['GET'])]
        #[OA\Get(
            path:"/api/avis",
            summary:"Afficher la liste des avis",

            responses: [
                new OA\Response(
                    response:201,
                    description:"Avis affiché avec succès",
                    content: new OA\JsonContent(
                        type:"array",
                        items: new OA\Items(
                            properties: [
                                new OA\Property(
                                    property:'note',
                                    type:"integer",
                                    example:5
                                ),
                                new OA\Property(
                                    property:'description',
                                    type:"string",
                                    example:"Ce menu est parfait de l'entrée au dessert !"
                                ),
                                new OA\Property(
                                    property:'status',
                                    type:"string",
                                    example:"Noël"
                                ),
                                new OA\Property(
                                    property:'utilisateur',
                                    type:"string",
                                    example:"Noël"
                                ),
                                new OA\Property(
                                    property:'commande',
                                    type:"string",
                                    example:"Noël"
                                )
                            ],
                            type:"object"
                        ),
                    ),
                ),
                new OA\Response(
                    response:404,
                    description:"Aucun avis trouvé.",
                )
            ]
        )]

    public function list(): Response 
    {
        $avis = $this->avis->findBy(['statut' => 'validé']);

        if(count($avis) === 0) {
            return $this->json(['message' => 'Aucun avis trouvé'], Response::HTTP_NOT_FOUND);
        }

        return $this->json(
            $avis,
            Response::HTTP_OK, 
            [], 
            ['groups' => ['avis:read']]
            );
    }
}