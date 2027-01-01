<?php 
#Service permettant de géocoder l'adresse de la prestation depuis la requête de l'utilisateur grâce à l'API d'IGN
namespace App\Service;

use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;

class DenormalisationService 
{
   public function denormaliserDonnees(PartialDenormalizationException $exception):ConstraintViolationList{
      $violations = new ConstraintViolationList();

      foreach($exception->getErrors() as $e) {
         $message = sprintf("Le type attendu est %s mais le type renseigné est %s", implode(', ', $e->getExpectedTypes()), $e->getCurrentType());
         $parameters = [];
         if($e->canUseMessageForUser()) {
            $parameters['hint'] = $e->getMessage();
         }
         $violations->add(new ConstraintViolation($message, ' ', $parameters, null, $e->getPath(), null));
      }


   if (null !== $extraAttributesError = $exception->getExtraAttributesError()) {
         foreach ($extraAttributesError->getExtraAttributes() as $extraAttribute) {
            $violations->add(new ConstraintViolation("Cet attribut n'est pas autorisé.", '', [], null, $extraAttribute, null));
         }
   }

   return $violations;
   }
}