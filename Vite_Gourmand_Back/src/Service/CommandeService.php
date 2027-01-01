<?php 
#Service permettant de calculer le prix d'un menu, d'actualiser le prix de la livraison et la restituion du matériel
namespace App\Service;

use App\Entity\Commande;
use App\Service\LivraisonService;

class CommandeService 
{
   public function __construct(
      private LivraisonService $livraisonService,
   ) 
   {}

   public function calculerPrixMenu(Commande $commande):float {
      $menu = $commande->getMenu();
      $prixUnitaire = $menu->getPrixParPersonne();
      $nombreMinimalDePersonnes = $menu->getNombrePersonneMinimum();
      $nombreDePersonnes = $commande->getNombrePersonne();

      if($nombreDePersonnes < $nombreMinimalDePersonnes) {
         throw new \InvalidArgumentException("Le nombre minimum de personne n'est pas atteint");
      }

      $prixInitial = round($prixUnitaire*$nombreDePersonnes, 2);

      if ($nombreDePersonnes >= $nombreMinimalDePersonnes+5) {
         $prixPrestation = round($prixInitial-($prixInitial*10/100), 2);
      } else {
         $prixPrestation = $prixInitial;
      }

      return $prixPrestation;
   }

   public function actualiserPrixLivraison(Commande $commande):void {
      $adresse = $commande->getAdressePrestation();
      $codePostal = $commande->getCodePostalPrestation();
      $ville = $commande->getVillePrestation();
      $commande->setPrixLivraison($this->livraisonService->calculerPrixLivraison($adresse, $codePostal, $ville));
   }

   public function actualiserRestitutionMateriel(Commande $commande, bool $ancienPret = false): bool | null {
      if($commande->isPretMateriel()) {
         return !$ancienPret ? false : $commande->isRestitutionMateriel();
      } 
      return null ;
   }

   public function verifierDisponibiliteMenu(Commande $commande, int $ancienNombresPersonnes = 0):void {
      $differenceNombrePersonnes = $commande->getNombrePersonne()-$ancienNombresPersonnes;
      $menu = $commande->getMenu();
      $stockRestant = $menu->getQuantiteRestante();
      if($differenceNombrePersonnes > $stockRestant) {
         throw new \InvalidArgumentException("La quantité souhaitée dépasse le stock restant.");
      }
   }

   public function actualiserStockMenu(Commande $commande, int $ancienNombresPersonnes = 0):void {
      $differenceNombrePersonnes = $commande->getNombrePersonne()-$ancienNombresPersonnes;
      $menu = $commande->getMenu();
      $stockRestant = $menu->getQuantiteRestante();
      $stockRestant=($stockRestant - $differenceNombrePersonnes);
      $menu->setQuantiteRestante($stockRestant);
   }

}
