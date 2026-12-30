// Appels à l'API du serveur : format commun des requêtes et des erreurs réseau
import { config } from "../../../../assets/js/config.js";

/**
 * Envoie une requête et retourne la réponse JSON.
 * Ne lève jamais d'erreur : un problème réseau donne { success: false, isNetworkError: true, message }.
 */
async function send(file, options) {
  try {
    const response = await fetch(`${config.API_URL}/${file}`, {
      method: "POST",
      ...options,
    });

    return await response.json();
  } catch (error) {
    return {
      success: false,
      isNetworkError: true,
      message: "Erreur de connexion au serveur",
    };
  }
}

export async function postApi(file, body) {
  return await send(file, {
    headers: {
      "Content-Type": "application/json",
    },
    body: JSON.stringify(body),
  });
}

// Envoi d'un fichier : le navigateur fixe lui-même l'en-tête Content-Type
export async function postForm(file, fields) {
  const formData = new FormData();
  Object.entries(fields).forEach(([name, value]) =>
    formData.append(name, value),
  );
  return await send(file, { body: formData });
}

// Action d'administration sur une ressource (events, users, contact_messages)
export async function postAdminApi(resource, action, token, data = {}) {
  return await postApi("adminApi.php", { resource, action, token, ...data });
}
