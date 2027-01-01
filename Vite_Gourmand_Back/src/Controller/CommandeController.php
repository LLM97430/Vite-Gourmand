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
use App\Service\LivraisonService;
use InvalidArgumentException;
use Symfony\Contracts\HttpClient\Exception\TimeoutExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface;
use App\Service\CommandeService;
use Doctrine\DBAL\LockMode;
use Throwable;
use Psr\Log\LoggerInterface;
use App\Service\NormalisationService;
use JsonException;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;


//Route générale de la gestion des commandes
#[Route('/api/commande', name: 'app_commande_')]
final class CommandeController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $manager,
        private CommandeRepository $repository,
        private UrlGeneratorInterface $urlGenerator,
        private MenuRepository $menuRepository,
        private LivraisonService $livraisonService,
        private CommandeService $commandeService,
        private LoggerInterface $logger,
        private NormalisationService $normaliser,
        private DenormalizerInterface $denormalizer,
        private ValidatorInterface $validator,
        ) 
    {
    }

    // Route permettant la création de commandes
    #[Route(name: 'new', methods: ['POST'])]
    public function new(Request $request, #[CurrentUser] Utilisateur $utilisateur): Response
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

        if (!is_array($data) || (!array_key_exists('menu', $data)) || (!is_int($data['menu'])) || $data['menu']<1 ) {
            return new JsonResponse("Votre requête n'est pas au format attendu", Response::HTTP_BAD_REQUEST);
        }

        $menuId = $data['menu'];
        $menu = $this->menuRepository->find($menuId);
        unset($data['menu']);

        
        
        // Vérification que le menu (critère obligatoire de la requête "commande") existe bien en base
        if(!$menu) {
            return new JsonResponse("Ce menu n'existe pas", Response::HTTP_BAD_REQUEST);
        }

        // Désérialisation des champs de la requête
        try {
            $commande = $this->denormalizer->denormalize(
                $data, 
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
                    AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
                    DenormalizerInterface::COLLECT_EXTRA_ATTRIBUTES_ERRORS => true,
                ]
            );
        } catch (PartialDenormalizationException $exception) {
            $violations = new ConstraintViolationList();

            if (null !== $extraAttributesError = $exception->getExtraAttributesError()) {
                foreach ($extraAttributesError->getExtraAttributes() as $extraAttribute) {
                    $violations->add(new ConstraintViolation("Cet attribut n'est pas autorisé.", '', [], null, $extraAttribute, null));
                }
            }

            // retourne la liste des violations à l'utilisateur
            return $this->json($violations, Response::HTTP_BAD_REQUEST);
            }

        // Complétude de la ligne "commande" 1/2
        $commande->setMenu($menu);
        $commande->setDateCommande(new DateTime());
        $commande->setStatut("en cours de traitement");
        $commande->setUtilisateur($utilisateur);

        //Normalisation du pays
        if($commande->getPaysPrestation() !== null) {
            $commande->setPaysPrestation(
                $this->normaliser->normaliserTexte(
                    $commande->getPaysPrestation()
                )
            );
        }

        $violations = $this->validator->validate($commande);
        if (count($violations)>0) {
            return $this->json(
                $violations,
                Response::HTTP_BAD_REQUEST,
            );
        }

        // Vérification de la disponibilité du menu demandé grâce au service compétent
        try {
            $this->commandeService->verifierDisponibiliteMenu($commande);
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        }

        $commande->setRestitutionMateriel($this->commandeService->actualiserRestitutionMateriel($commande));

        // Calcul du prix du menu grâce au service compétent
        try {
            $commande->setPrixMenu($this->commandeService->calculerPrixMenu($commande));
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        }

        // Complétude de la ligne "commande" 1/2
        $adressePrestation = $commande->getAdressePrestation();
        $cpPrestation = $commande->getCodePostalPrestation();
        $villePrestation = $commande->getVillePrestation();

        // Calcul du prix de livraison grâce au service compétent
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

        // Sécurisation transactionnelle du menu (et blocage des autres commandes pour écarter le risque de commandes simultanées)
        try{
            $this->manager->getConnection()->beginTransaction();            
            $this->manager->refresh($menu, LockMode::PESSIMISTIC_WRITE);
            $this->commandeService->verifierDisponibiliteMenu($commande);
            $this->commandeService->actualiserStockMenu($commande);
            $this->manager->persist($commande);
            $this->manager->flush();
            $this->manager->getConnection()->commit();
        } catch (InvalidArgumentException $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        } catch (Throwable $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            $this->logger->error("Échec de la création d'une commande", [
                "Type d'erreur" => '500 error', 
                "Message" => "Échec de la création d'une commande", 
                "menu concerné" => $menuId,
                "exception" => $exception
                ]);
            return new JsonResponse("Malheureusement, votre commande n'a pas pu aboutir.", Response::HTTP_INTERNAL_SERVER_ERROR, [], false);
        } 

        // Renvoi des éléments de la commande créée au client 
        $location = $this->urlGenerator->generate(
            'app_commande_show',
            ['numeroCommande' => $commande->getNumeroCommande()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );

        return $this->json($commande, Response::HTTP_CREATED, ["Location" => $location], ['groups' => ['commande:read']]);
    }

    // Route permettant la consultation de commandes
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

    // Route permettant la modification de commandes

    #[Route('/{numeroCommande}', name: 'edit', methods: ['PATCH'])]
    public function edit(int $numeroCommande, Request $request, #[CurrentUser] Utilisateur $utilisateur): Response{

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
        
        $commande = $this->repository->find($numeroCommande);

        // Erreur en cas de commande non identifiée
        if(!$commande){
            throw $this->createNotFoundException("Il n'y a pas de commande identifiée {$numeroCommande}");
        }

        $menu = $commande->getMenu();
        $menuId = $menu->getId();

        // Sécurisation transactionnelle du menu (et blocage des autres commandes pour écarter le risque de commandes simultanées)
        try{
            $this->manager->getConnection()->beginTransaction();            

            $this->manager->refresh($commande, LockMode::PESSIMISTIC_WRITE);

            // Récupération du créateur de la commande
            $createurCommande = $commande->getUtilisateur()->getId();

            // Vérification de l'utilisateur tentant d'accéder à la commande (accès autorisé au créateur de la commande si la commande est encore en cours de traitement, ou à un employé)
            if($createurCommande !== $utilisateur->getId()) {
                if(!($this->isGranted('ROLE_EMPLOYE')))  {
                    if ($this->manager->getConnection()->isTransactionActive()) {
                        $this->manager->getConnection()->rollBack();
                    }
                return new JsonResponse("Vous n'êtes pas autorisé à accéder à cette page", Response::HTTP_FORBIDDEN, [], false);
                }
            }

            // Vérification que le statut de la commande n'est ni annulée ni terminée
            if(in_array($commande->getStatut(), ["annulée", "terminée"], true)) {
                if ($this->manager->getConnection()->isTransactionActive()) {
                    $this->manager->getConnection()->rollBack();
                }
            return new JsonResponse("L'avancement de votre commande ne permet plus sa modification", Response::HTTP_CONFLICT, [], false);
            }

            // Vérification que lutilisateur est employé et la commande plus en cours de traitement
            if(!($this->isGranted('ROLE_EMPLOYE')) && $commande->getStatut()!=="en cours de traitement") {
                if ($this->manager->getConnection()->isTransactionActive()) {
                    $this->manager->getConnection()->rollBack();
                }
                return new JsonResponse("Vous n'êtes pas autorisé à accéder à cette page", Response::HTTP_FORBIDDEN, [], false);
            }

            // L'ancien nombre d'invités permettra de calculer le delta lors de la vérification du stock disponible et de son actualisation
            $ancienNombrePersonnes = $commande->getNombrePersonne();

            $ancienneAdresse = $this->normaliser->normaliserTexte($commande->getAdressePrestation());

            $ancienCodePostal = $this->normaliser->normaliserTexte($commande->getCodePostalPrestation());

            $ancienneVille = $this->normaliser->normaliserTexte($commande->getVillePrestation());

            $ancienPret = $commande->isPretMateriel();

            $this->manager->refresh($menu, LockMode::PESSIMISTIC_WRITE);

            
            // Désérialisation des données de la requête
            try {
                $commande = $this->denormalizer->denormalize(
                    $data,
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
                        AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false,
                        DenormalizerInterface::COLLECT_EXTRA_ATTRIBUTES_ERRORS => true,
                        AbstractNormalizer::OBJECT_TO_POPULATE => $commande
                    ]
                );
            } catch (PartialDenormalizationException $exception) {
            $violations = new ConstraintViolationList();

            if (null !== $extraAttributesError = $exception->getExtraAttributesError()) {
                foreach ($extraAttributesError->getExtraAttributes() as $extraAttribute) {
                    $violations->add(new ConstraintViolation("Cet attribut n'est pas autorisé.", '', [], null, $extraAttribute, null));
                }
            }

            // retourne la liste des violations à l'utilisateur
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }

            return $this->json($violations, Response::HTTP_BAD_REQUEST);
            }

            // Normalisation du pays
            if ($commande->getPaysPrestation() !== null) {
                $commande->setPaysPrestation(
                    $this->normaliser->normaliserTexte(
                        $commande->getPaysPrestation()
                    )
                );
            }

            // Validation de l'entité
            $violations = $this->validator->validate($commande);

            if (count($violations) > 0) {
                if ($this->manager->getConnection()->isTransactionActive()) {
                    $this->manager->getConnection()->rollBack();
                }

                return $this->json(
                    $violations,
                    Response::HTTP_BAD_REQUEST
                );
            }

            // Vérification si le nombre d'invités évolue, et le cas échéant, vérification du stock et actualisation de tarif
            if($ancienNombrePersonnes != $commande->getNombrePersonne()) {
                $this->commandeService->verifierDisponibiliteMenu($commande, $ancienNombrePersonnes);
                $commande->setPrixMenu($this->commandeService->calculerPrixMenu($commande));
                }

            $this->commandeService->actualiserStockMenu($commande,$ancienNombrePersonnes);
            if(
                $ancienneAdresse !== $this->normaliser->normaliserTexte($commande->getAdressePrestation())
                ||
                $ancienCodePostal !== $this->normaliser->normaliserTexte($commande->getCodePostalPrestation())
                || 
                $ancienneVille !== $this->normaliser->normaliserTexte($commande->getVillePrestation())
            ) {
                $this->commandeService->actualiserPrixLivraison($commande);
            }

            $commande->setRestitutionMateriel($this->commandeService->actualiserRestitutionMateriel($commande, $ancienPret));

            $this->manager->persist($commande);
            $this->manager->flush();
            $this->manager->getConnection()->commit();
        } catch (InvalidArgumentException $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        } catch (TimeoutExceptionInterface $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            return new JsonResponse("Le service de livraison met trop de temps à répondre.", Response::HTTP_GATEWAY_TIMEOUT, [], false);
        } catch(TransportExceptionInterface $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            return new JsonResponse("Le service de livraison est temporairement indisponible.", Response::HTTP_SERVICE_UNAVAILABLE, [], false);
        } catch(ClientExceptionInterface | ServerExceptionInterface | DecodingExceptionInterface $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            return new JsonResponse("Le service de livraison a retourné une réponse inexploitable.", Response::HTTP_BAD_GATEWAY, [], false);
        } catch (Throwable $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            $this->logger->error("Échec de la modification d'une commande", [
            "Type d'erreur" => '500 error', 
            "Message" => "Échec de la modification d'une commande", 
            "menu concerné" => $menuId,
            "exception" => $exception
            ]);
            return new JsonResponse("Malheureusement, votre commande n'a pas pu être modifiée.", Response::HTTP_INTERNAL_SERVER_ERROR, [], false);
        }
        return new JsonResponse(null, Response::HTTP_NO_CONTENT);        
    }

        // Route permettant l'annulation de commandes
    #[Route('/{numeroCommande}/annulation', name: 'cancel', methods: ['PATCH'])]
    public function cancel(int $numeroCommande, #[CurrentUser] Utilisateur $utilisateur): Response{
        $commande = $this->repository->find($numeroCommande);

        if(!$commande){
            throw $this->createNotFoundException("Il n'y a pas de commande identifiée {$numeroCommande}");
        }


        // Sécurisation transactionnelle en cas d'annulation par le propriétaire de la commande, l'employé et l'administrateur simultanément
        try {
            $this->manager->getConnection()->beginTransaction();
            $this->manager->refresh($commande, LockMode::PESSIMISTIC_WRITE);

            // Récupération du créateur de la commande
            $createurCommande = $commande->getUtilisateur()->getId();

            // Vérification de l'utilisateur tentant d'accéder à la commande (accès autorisé au créateur de la commande si la commande est encore en cours de traitement, ou à un employé)
            if($createurCommande !== $utilisateur->getId()) {
                if(!($this->isGranted('ROLE_EMPLOYE')))  {
                    if ($this->manager->getConnection()->isTransactionActive()) {
                        $this->manager->getConnection()->rollBack();
                    }
                return new JsonResponse("Vous n'êtes pas autorisé à accéder à cette page", Response::HTTP_FORBIDDEN, [], false);
                }
            }

            // Vérification que le statut de la commande est encore "en cours de traitement"
            if($commande->getStatut() !== "en cours de traitement") {
                if ($this->manager->getConnection()->isTransactionActive()) {
                    $this->manager->getConnection()->rollBack();
                }
            return new JsonResponse("L'avancement de votre commande ne permet plus son annulation", Response::HTTP_CONFLICT, [], false);
            }

            $menu = $commande->getMenu();
            $this->manager->refresh($menu, LockMode::PESSIMISTIC_WRITE);

            $commande->setStatut("annulée");
            $menu->setQuantiteRestante($menu->getQuantiteRestante()+$commande->getNombrePersonne());

            $this->manager->flush();
            $this->manager->getConnection()->commit();
            return $this->json(['message'=>"La commande est annulée."]);
        } catch (InvalidArgumentException $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            return new JsonResponse($exception->getMessage(), Response::HTTP_BAD_REQUEST, [], false);
        } catch (Throwable $exception) {
            if ($this->manager->getConnection()->isTransactionActive()) {
                $this->manager->getConnection()->rollBack();
            }
            $this->logger->error("Échec de l'annulation d'une commande", [
            "Type d'erreur" => '500 error', 
            "Message" => "Échec de l'annulation d'une commande", 
            "commande concernée" => $commande->getNumeroCommande(),
            "exception" => $exception
            ]);
            return new JsonResponse("Malheureusement, votre commande n'a pas pu être annulée.", Response::HTTP_INTERNAL_SERVER_ERROR, [], false);
        }
    }

    // Route permettant la suppression de commandes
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
