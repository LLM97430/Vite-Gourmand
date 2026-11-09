const getHoraires = () => {
   const horaires = document.getElementById('horaires');


   fetch('http://127.0.0.1:8001/api/horaire/6')
      .then((response) => response.json())
      .then((json) => {
         console.log(json);
         horaires.textContent += `${json.jour} de ${json.heureOuverture} à ${json.heureFermeture}`
      });
}

getHoraires();