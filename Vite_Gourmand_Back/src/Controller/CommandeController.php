<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Utilisateur;
use App\Repository\CommandeRepository;
use App\Repository\MenuRepository;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\SerializerInterface;
use App\Service\LivraisonService;
use InvalidArgumentException;
use Symfony\Contracts\HttpClient\Exception\TimeoutExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use App\Service\CommandeService;


#[Route('/api/commande', name: 'app_commande_')]
final class CommandeController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $manager,
        private CommandeRepository $repository,
        private SerializerInterface $serializer,
        private UrlGeneratorInterface $urlGenerator,
        private MenuRepository $menuRepository,
        private LivraisonService $livraisonService,
        private CommandeService $commandeService,
        ) 
    {
    }

    #[Route(name: 'new', methods: ['POST'])]
    public function new(Request $request, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        if(trim($request->getContent()) === "") {
            return new JsonResponse("Le corps de la requête est obligatoire", Response::HTTP_BAD_REQUEST, [], false);
        }

        $data = json_decode($request->getContent(), true);
        $menuId = $data['menu'];
        $menu = $this->menuRepository->find($menuId);
        
        if(!$menu) {
            return new JsonResponse("Ce menu n'existe pas", Response::HTTP_BAD_REQUEST, [], false);
        }

        $commande = $this->serializer->deserialize(
            $request->getContent(), 
            Commande::class, 
            'json',
            [
                AbstractNormalizer::ATTRIBUTES => [
                    'datePrestation', 
                    'heureLivraison', 
                    'nombrePersonne', 
                    'pretMateriel',
                    'adressePrestation',
                    'codePostalPrestation',
                    'villePrestation',
                    'paysPrestation',
                ]
            ]
        );
        $commande->setMenu($menu);
        $commande->setDateCommande(new DateTime());
        $commande->setStatut("en cours de traitement");
        $commande->setUtilisateur($utilisateur);

        try {
            $this->commandeService->verifierDisponibiliteMenu($commande);
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        }


        if($commande->isPretMateriel()) {
            $commande->setRestitutionMateriel(false);
        } else {
            $commande->setRestitutionMateriel(null);
        }

        try {
            $commande->setPrixMenu($this->commandeService->calculerPrixMenu($commande));
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        }

        $adressePrestation = $commande->getAdressePrestation();
        $cpPrestation = $commande->getCodePostalPrestation();
        $villePrestation = $commande->getVillePrestation();

        try {
            $prixLivraison = $this->livraisonService->calculerPrixLivraison($adressePrestation, $cpPrestation, $villePrestation);
            $commande->setPrixLivraison($prixLivraison);
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        } catch (TimeoutExceptionInterface $exception) {
            return new JsonResponse("Le service de livraison met trop de temps à répondre.", Response::HTTP_GATEWAY_TIMEOUT, [], false);
        } catch(TransportExceptionInterface $exception) {
            return new JsonResponse("Le service de livraison est temporairement indisponible.", Response::HTTP_SERVICE_UNAVAILABLE, [], false);
        } catch(ClientExceptionInterface | ServerExceptionInterface | DecodingExceptionInterface $exception) {
            return new JsonResponse("Le service de livraison a retourné une réponse inexploitable.", Response::HTTP_BAD_GATEWAY, [], false);
        }

        $this->commandeService->actualiserStockMenu($commande);

        $this->manager->persist($commande);
        $this->manager->flush();

        $location = $this->urlGenerator->generate(
            'app_commande_show',
            ['numeroCommande' => $commande->getNumeroCommande()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        return $this->json($commande, Response::HTTP_CREATED, ["Location" => $location], ['groups' => ['commande:read']]);
    }

    #[Route('/{numeroCommande}', name: 'show', methods: ['GET'])]
    public function show(int $numeroCommande, #[CurrentUser] Utilisateur $utilisateur): Response
    {
        $commande = $this->repository->find($numeroCommande);

        if(!$commande){
            throw $this->createNotFoundException("Il n'y a pas de commande identifiée {$numeroCommande}");
        }

        $createurCommande = $commande->getUtilisateur()->getId();

        if($createurCommande !== $utilisateur->getId()) {
            if(!($this->isGranted('ROLE_EMPLOYE')))  {
                return new JsonResponse("Vous n'êtes pas autorisé à accéder à cette page", Response::HTTP_FORBIDDEN, [], false);
            }
        }

        return $this->json($commande, Response::HTTP_OK, [], ['groups' => ['commande:read']]);
    }


    #[Route('/{numeroCommande}', name: 'edit', methods: ['PATCH'])]
    public function edit(int $numeroCommande, Request $request, #[CurrentUser] Utilisateur $utilisateur): Response{
        $commande = $this->repository->find($numeroCommande);

        if(!$commande){
            throw $this->createNotFoundException("Il n'y a pas de commande identifiée {$numeroCommande}");
        }

        $createurCommande = $commande->getUtilisateur()->getId();

        if($createurCommande !== $utilisateur->getId() || ($commande->getStatut() !== "en cours de traitement") ) {
            if(!($this->isGranted('ROLE_EMPLOYE')))  {
                return new JsonResponse("Vous n'êtes pas autorisé à accéder à cette page", Response::HTTP_FORBIDDEN, [], false);
            }
        }

        $ancienNombrePersonnes = $commande->getNombrePersonne();

        $commande = $this->serializer->deserialize(
            $request->getContent(),
            Commande::class,
            'json',
            [
                AbstractNormalizer::ATTRIBUTES => [
                    'datePrestation', 
                    'heureLivraison', 
                    'nombrePersonne', 
                    'pretMateriel',
                    'adressePrestation',
                    'codePostalPrestation',
                    'villePrestation',
                    'paysPrestation',
                ],
                AbstractNormalizer::OBJECT_TO_POPULATE => $commande
            ]
        );

        if($ancienNombrePersonnes != $commande->getNombrePersonne()) {
            try {
                $this->commandeService->verifierDisponibiliteMenu($commande, $ancienNombrePersonnes);
            } catch (InvalidArgumentException $exception) {
                return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
            }

            try {
                $commande->setPrixMenu($this->commandeService->calculerPrixMenu($commande));
            } catch (InvalidArgumentException $exception) {
                return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
            }
        }


        $this->commandeService->actualiserStockMenu($commande, $ancienNombrePersonnes);
        $this->manager->flush();

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
        
    }

    #[Route('/{numeroCommande}', name: 'delete', methods: ['DELETE'])]
    public function delete(int $numeroCommande): Response{
        $commande = $this->repository->find($numeroCommande);

        if(!$commande){
            throw $this->createNotFoundException("Il n'y a pas de commande identifiée {$numeroCommande}");
        }

        if(!($this->isGranted('ROLE_ADMIN')))  {
            return new JsonResponse("Vous n'êtes pas autorisé à accéder à cette page", Response::HTTP_FORBIDDEN, [], false);
        }

    $this->manager->remove($commande);
    $this->manager->flush();

    return $this->json(['message'=>"La commande est supprimée."]);
    }
}
