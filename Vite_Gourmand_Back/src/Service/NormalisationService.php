<?php 
#Service permettant de normaliser un texte
namespace App\Service;

use Transliterator;

class NormalisationService 
{
   public function normaliserTexte(string $texte):string {
      $transliterator = Transliterator::create('Any-Latin; Latin-ASCII');
      $result = $transliterator?->transliterate(mb_strtolower(trim($texte)));
      if(!is_string($result)) {
         throw new \RuntimeException("Une erreur s'est produite lors du traitement du texte.");
      }
      return $result;
   }
}