const getAvis = async () => {
   const carouselInner = document.querySelector('#carouselMultiple .carousel-inner');

   try {
      const response = await fetch('http://127.0.0.1:8001/api/avis');
      if(!response.ok) {
         if(response.status === 404) {
            throw new Error("Aucun avis trouvé");
         }
         throw new Error("Erreur lors de la récupération des avis");
      }
      
      const avisListe = await response.json();
      const meilleursAvis = avisListe.filter(avis => Number(avis.note) >= 4);
      meilleursAvis.sort(()=> Math.random() - 0.5);
      const cinqmeilleursAvis = meilleursAvis.slice(0, 5);

      for (let i=0; i<cinqmeilleursAvis.length; i++) {
         const carouselItem = document.createElement("div");
         if (i === 0) {
            carouselItem.className = "carousel-item active";
         }
         else {
         carouselItem.className = "carousel-item";
         }
         const avis = cinqmeilleursAvis[i];
         const carteAvis = document.createElement("div");
         carteAvis.className = "card";
         carteAvis.style.maxWidth = "320px";
         const cardBody = document.createElement("div");
         cardBody.className = "card-body";
         const titreAvis = document.createElement("h4");
         titreAvis.className = "card-title";
         titreAvis.textContent = avis.utilisateur?.prenom + " " + avis.note + "/5";
         const commandeAvis = document.createElement("p");
         commandeAvis.className = "card-subtitle fg-3";
         commandeAvis.textContent = avis.commande?.menu?.titre ?? "Menu inconnu";
         const commentaireAvis = document.createElement("p");
         commentaireAvis.className = "card-text";
         commentaireAvis.textContent = avis.description;
         cardBody.appendChild(titreAvis);
         cardBody.appendChild(commandeAvis);
         cardBody.appendChild(commentaireAvis);
         carteAvis.appendChild(cardBody);
         carouselItem.appendChild(carteAvis);
         carouselInner.appendChild(carouselItem);
      }
   }

   catch (error) {
      console.error(error);
         const carteAvis = document.createElement("div");
         carteAvis.className = "card";
         carteAvis.style.maxWidth = "320px";
         const cardBody = document.createElement("div");
         cardBody.className = "card-body";
         const titreAvis = document.createElement("h4");
         titreAvis.className = "card-title";
         titreAvis.textContent = error.message;
         cardBody.appendChild(titreAvis);
         carteAvis.appendChild(cardBody);
         carouselInner.appendChild(carteAvis);
   }

}

getAvis();