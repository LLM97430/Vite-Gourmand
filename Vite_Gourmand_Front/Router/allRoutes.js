import Route from "./Route.js";

//Définition des routes
export const allRoutes = [
   new Route("/Vite_Gourmand_Front/", "Accueil", "/Vite_Gourmand_Front/pages/home.html", "/Vite_Gourmand_Front/pages/home.js"),
   new Route("/Vite_Gourmand_Front/menus", "Nos menus", "/Vite_Gourmand_Front/pages/menus.html"),
   new Route("/Vite_Gourmand_Front/inscription", "Inscription", "/Vite_Gourmand_Front/auth/inscription.html", "/Vite_Gourmand_Front/auth/inscription.js"),
   new Route("/Vite_Gourmand_Front/connexion", "Connexion", "/Vite_Gourmand_Front/auth/connexion.html", "/Vite_Gourmand_Front/auth/connexion.js"),
   new Route("/Vite_Gourmand_Front/commandes", "Commandes", "/Vite_Gourmand_Front/pages/commandes.html", "/Vite_Gourmand_Front/pages/commandes.js"),

]

export const websiteName = "Vite & Gourmand";