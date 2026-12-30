<?php 
#Service permettant de géocoder l'adresse de la prestation depuis la requête de l'utilisateur grâce à l'API d'IGN
namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use App\Service\NormalisationService;

class LivraisonService 
{
   private const LONGITUDE_DEPART = -0.577233;
   private const LATITUDE_DEPART = 44.837654;
   private const CODE_INSEE_BORDEAUX = "33063";

   public function __construct(
      private HttpClientInterface $clientInterface,
      private NormalisationService $normaliser,
   )   
   {
   }

   public function calculerPrixLivraison(
      string $adresse,
      string $codePostal,
      string $ville,
   ):float 
   {

      //Utilisation de l'API de Geocodage pour calculer la distance entre le lieu de la prestation et Bordeaux et les frais de livraison correspondants
      $resultatGeocodage = $this->geocoderAdresse($adresse, $codePostal, $ville); //Géocodage de l'adresse de la prestation
      if(empty($resultatGeocodage["features"]) 
         || !is_array($resultatGeocodage["features"])
         || empty($resultatGeocodage["features"][0])
         || !is_array($resultatGeocodage["features"][0])) {
         throw new \InvalidArgumentException("Votre requête n'a retourné aucune adresse"); //Si le tableau de résultat retourné est vide ou inexistant
      }
      
      if(!isset($resultatGeocodage["features"][0]["geometry"]["coordinates"][0]) 
         || !is_numeric($resultatGeocodage["features"][0]["geometry"]["coordinates"][0])) {
         throw new \InvalidArgumentException("Votre requête n'a retourné aucune coordonnée"); // Si le résultat ne retourne pas de coordonnées
      }
      $longitude = $resultatGeocodage["features"][0]["geometry"]["coordinates"][0];

      if(!isset($resultatGeocodage["features"][0]["geometry"]["coordinates"][1]) 
         || !is_numeric($resultatGeocodage["features"][0]["geometry"]["coordinates"][1])) {
         throw new \InvalidArgumentException("Votre requête n'a retourné aucune coordonnée"); // Si le résultat ne retourne pas de coordonnées
      }
      $latitude = $resultatGeocodage["features"][0]["geometry"]["coordinates"][1];

      if(!isset($resultatGeocodage["features"][0]["properties"]["score"]) 
         || !is_numeric($resultatGeocodage["features"][0]["properties"]["score"])) {
         throw new \InvalidArgumentException("Votre requête n'a retourné aucun score"); //Si le résultat ne retourne pas de score
      }
      $score = $resultatGeocodage["features"][0]["properties"]["score"];

      if($score < 0.70) { //Filtre les scores trop faibles qui pourraient amener un résultat incorrect
         throw new \InvalidArgumentException("Les résultats obtenus ne permettent pas de retrouver l'adresse de la prestation.");
      }

      if(empty($resultatGeocodage['features'][0]['properties']['citycode']) 
         || !is_string($resultatGeocodage['features'][0]['properties']['citycode'])) {
         throw new \InvalidArgumentException("Le code INSEE de la commune de prestation n'a pas été identifié");
      }
      if(empty($resultatGeocodage['features'][0]['properties']['postcode']) 
         || !is_string($resultatGeocodage['features'][0]['properties']['postcode']) 
         || ($resultatGeocodage['features'][0]['properties']['postcode'] !== $codePostal)) {
         throw new \InvalidArgumentException("Le code postal de la commune de prestation ne correspond pas au celui du résultat identifié");
      }
      if(
         empty($resultatGeocodage['features'][0]['properties']['city']) 
         || 
         !is_string($resultatGeocodage['features'][0]['properties']['city']) 
         || 
         $this->normaliser->normaliserTexte($resultatGeocodage['features'][0]['properties']['city']) !== $this->normaliser->normaliserTexte(($ville))) {
         throw new \InvalidArgumentException("La commune de prestation ne correspond pas à celle du résultat identifié");
      }
      if($resultatGeocodage['features'][0]['properties']['citycode'] !== self::CODE_INSEE_BORDEAUX) {
         $resultatItineraire = $this->calculerDistance(self::LONGITUDE_DEPART, self::LATITUDE_DEPART, $longitude, $latitude); //Calcul de l'itinéraire entre le lieu de départ (Hôtel de ville de Bordeaux) et l'adresse de la prestation
         if((!isset($resultatItineraire['distance']) 
            || !is_numeric($resultatItineraire['distance']) 
            || ($resultatItineraire['distance'] < 0) )) {
            throw new \InvalidArgumentException("Les résultats obtenus ne permettent pas de calculer l'itinéraire jusqu'à l'adresse de la prestation.");
         }
         $distance = $resultatItineraire["distance"]; // Récupération de la distance entre les deux points
         $prixLivraison = round(5+(0.59*$distance), 2); // Calcul des frais de livraison selon les modalités métiers
      } else {
         $prixLivraison = 0;
      }
   return $prixLivraison;
   }

   public function geocoderAdresse(
      string $adresse,
      string $codePostal,
      string $ville,
   ):array 

   {
      $response =$this->clientInterface->request(
         'GET',
         'https://data.geopf.fr/geocodage/search',
         ['query' => [
            'q' => $adresse.' '.$ville,
            'postcode' => $codePostal,
            'limit' => 1,
            ]],
      );
      return $response->toArray();
   }
   

   public function calculerDistance(float $longitudeDepart, float $latitudeDepart, float $longitudeArrivee, float $latitudeArrivee):array {
      $response=$this->clientInterface->request(
         'GET',
         'https://data.geopf.fr/navigation/itineraire',
         [
            'query' => [
               'resource' => 'bdtopo-osrm',
               'start' => $longitudeDepart.','.$latitudeDepart,
               'end' => $longitudeArrivee.','.$latitudeArrivee,
               'profile' => 'car',
               'optimization' => 'fastest',
               'distanceUnit' => 'kilometer'
            ]
         ]
      );
      return $response->toArray();
   }
}
