<?php

namespace App\Controller;

use App\Entity\Horaire;
use App\Repository\HoraireRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use OpenApi\Attributes as OA; 
use Symfony\Component\Validator\Validator\ValidatorInterface;



#[Route('/api/horaire', name: 'app_horaire_')]
final class HoraireController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $manager,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
        ) 
    {
    }

    #[Route(name: 'new', methods: ['POST'])]
        #[OA\Post(
        path:"/api/horaire",
        summary:"Ajouter un horaire",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Créer les jours, horaires d'ouverture et de fermeture",
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property:'jour',
                        type:"string",
                        example:"Lundi"
                    ),
                    new OA\Property(
                        property:'heureOuverture',
                        type:"string",
                        example:"12h00"
                    ),
                    new OA\Property(
                        property:'heureFermeture',
                        type:"string",
                        example:"19h00"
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
                            property:'jour',
                            type:"string",
                            example:"Lundi"
                        ),
                        new OA\Property(
                            property:'heureOuverture',
                            type:"string",
                            example:"12h00"
                        ),
                        new OA\Property(
                            property:'heureFermeture',
                            type:"string",
                            example:"19h00"
                        )
                    ],
                    type:"object"
                )
            )
        ]
    )]

    public function new(Request $request): Response
    {

        $horaire = $this->serializer->deserialize(
            $request->getContent(), 
            Horaire::class, 
            'json',
            [
                AbstractNormalizer::ATTRIBUTES => ['jour', 'heureOuverture', 'heureFermeture'] // Autorise uniquement la création de 'jour', 
            ]
        );

        $errors = $this->validator->validate($horaire);

        if(count($errors) > 0) {
            $errorsString = (string) $errors;

            return new JsonResponse($errorsString, Response::HTTP_BAD_REQUEST);
        }

        $this->manager->persist($horaire);
        $this->manager->flush();
    
        return $this->json($horaire, Response::HTTP_CREATED, [], ['groups' => ['horaire:read']]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
        #[OA\Get(
        path:"/api/horaire/{id}",
        summary:"Afficher un horaire",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Afficher les jours, horaires d'ouverture et de fermeture",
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
                        property:'heureOuverture',
                        type:"string",
                        example:"12h00"
                    ),
                    new OA\Property(
                        property:'heureFermeture',
                        type:"string",
                        example:"19h00"
                    )
                ],
                type:'object'
            )
        ),

        responses: [
            new OA\Response(
                response:200,
                description:"Horaire affiché avec succès",
                content: new OA\JsonContent(
                properties: [
                        new OA\Property(
                            property:'jour',
                            type:"string",
                            example:"Lundi"
                        ),
                        new OA\Property(
                            property:'heureOuverture',
                            type:"string",
                            example:"12h00"
                        ),
                        new OA\Property(
                            property:'heureFermeture',
                            type:"string",
                            example:"19h00"
                        )
                    ],
                    type:"object"
                )
            ),
            new OA\Response(
            response:404,
            description:"Aucun horaire trouvé",
            )
        ]
    )]

    public function show(int $id, HoraireRepository $horaireRepository): Response
    {
        $horaire = $horaireRepository->find($id);

        if(!$horaire) {
            return $this->json(['message' => 'Aucun horaire trouvé'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($horaire, Response::HTTP_OK, [], ['groups' => ['horaire:read']]);
    }

    #[Route('/{id}', name: 'edit', methods: ['PATCH'])]
        #[OA\Patch(
        path:"/api/horaire/{id}",
        summary:"Actualiser un horaire",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Actualiser les jours, horaires d'ouverture et de fermeture",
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
                        property:'heureOuverture',
                        type:"string",
                        example:"12h00"
                    ),
                    new OA\Property(
                        property:'heureFermeture',
                        type:"string",
                        example:"19h00"
                    )
                ],
                type:'object'
            )
        ),

        responses: [
            new OA\Response(
                response:200,
                description:"Horaire actualisé avec succès",
                content: new OA\JsonContent(
                properties: [
                        new OA\Property(
                            property:'jour',
                            type:"string",
                            example:"Lundi"
                        ),
                        new OA\Property(
                            property:'heureOuverture',
                            type:"string",
                            example:"12h00"
                        ),
                        new OA\Property(
                            property:'heureFermeture',
                            type:"string",
                            example:"19h00"
                        )
                    ],
                    type:"object"
                )
            ),
            new OA\Response(
            response:404,
            description:"Aucun horaire trouvé",
            )
        ]
    )]

    public function edit(int $id, HoraireRepository $horaireRepository, Request $request): Response
    {

        $horaire = $horaireRepository->find($id);

        if($horaire) {
        
            $this->serializer->deserialize(
                $request->getContent(), 
                Horaire::class, 
                'json', 
                [
                AbstractNormalizer::OBJECT_TO_POPULATE=>$horaire,
                AbstractNormalizer::ATTRIBUTES => ['jour', 'heureOuverture', 'heureFermeture'] // Autorise la modification de jour, heureOuverture et heureFermeture uniquement
                ]
            );

        $errors = $this->validator->validate($horaire);

        if(count($errors) > 0) {
            $errorsString = (string) $errors;

            return new JsonResponse($errorsString, Response::HTTP_BAD_REQUEST);
        }

            $this->manager->flush();

            return $this->json($horaire, Response::HTTP_OK, [], ['groups' => ['horaire:read']]);
        }

        return new JsonResponse(null, Response::HTTP_NOT_FOUND);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'])]
        #[OA\Delete(
        path:"/api/horaire/{id}",
        summary:"Supprimer un horaire",
        requestBody: new OA\RequestBody(
            required:true,
            description:"Supprimer les jours, horaires d'ouverture et de fermeture",
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property:'id',
                        type:"int",
                        example:"1"
                    ),
                ],
                type:'object'
            )
        ),

        responses: [
            new OA\Response(
                response:200,
                description:"Horaire supprimé avec succès",
            )
        ]
    )]
    
    public function delete(int $id, HoraireRepository $horaireRepository): Response{
    $horaire = $horaireRepository->find($id);

    if(!$horaire){
        throw $this->createNotFoundException("Aucun horaire trouvé");
    }
    $this->manager->remove($horaire);
    $this->manager->flush();

    return $this->json(['message'=>"Horaire supprimé avec succès."]);
    }
}