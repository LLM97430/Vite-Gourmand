// Vérification de la validité des champs du formulaire d'inscription
(() => {
   'use strict'

   const forms = document.querySelectorAll('form[data-bs-validate]')

   for (const form of forms) {
      form.addEventListener('submit', event => {
         if (!form.checkValidity()) {
         event.preventDefault()
         event.stopPropagation()
         }

         for (const control of form.elements) {
         if (control.willValidate) {
            control.setAttribute('aria-invalid', String(!control.validity.valid))
         }
         }
      })

      // Nettoyage de l'attribut aria-invalid lorsque les utilisateurs corrigent les champs individuels
      form.addEventListener('input', event => {
         const control = event.target
         if (control.willValidate && control.hasAttribute('aria-invalid')) {
         control.setAttribute('aria-invalid', String(!control.validity.valid))
         }
      })
   }
})()

//Majoration du tarif si livraison en dehors de Bordeaux
const majorationTarifaire = () => {
   const villeDeLivraison = document.getElementById('ville').value.toLowerCase();
   const vlldeDeLivraisonFeedback = document.getElementById('villeFeedback');
   if(villeDeLivraison !== 'bordeaux') {
      vlldeDeLivraisonFeedback.textContent = "Attention : une facturation de 5€, majorée de 59 centimes par kilomètre parcouru, sera appliquée pour les livraisons en dehors de Bordeaux.";
   }


}

const rangeWrapper = document.querySelector('.form-range');
const rangeInput = document.querySelector('.form-range-input');

// Détruire l'instance auto-crée s'il en existe une
const existing = bootstrap.Range.getInstance(rangeWrapper)
if(existing) {
   existing.dispose()
}

// Créer une nouvelle instance
const range = new bootstrap.Range(rangeWrapper, {
   bubble:true,
   formatter: value => value
})

// Forcer le recalcul après init
range.update();

// Forcer la position X de la bulle
function updateBubblePosition() {
   const bubble = rangeWrapper.querySelector('.form-range-bubble');
   if (!bubble) return;

   const min = Number(rangeInput.min) || 10;
   const max = Number(rangeInput.max) || 50;
   const val = Number(rangeInput.value);
   const percent = (val - min) / (max - min);

   // Positionne la bulle
   bubble.style.left = `calc(${percent * 100}% )`;
   bubble.style.transform = 'translateX(-50%)';
   bubble.style.position = 'absolute';
}

// Écoute
rangeInput.addEventListener('input', updateBubblePosition);

// Position initiale
updateBubblePosition();