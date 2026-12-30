// Appels à l'API du serveur : format commun des requêtes et des erreurs réseau

import { config } from "../config.js";
import { t } from "./i18n.js";

/**
 * Envoie une action à un fichier de l'API et retourne sa réponse JSON.
 * Ne lève jamais d'erreur : un problème réseau donne { success: false, message }.
 */
export async function postApi(file, body) {
  try {
    const response = await fetch(`${config.API_URL}/${file}`, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(body),
    });

    return await response.json();
  } catch (error) {
    return {
      success: false,
      message: t("common.serverError"),
    };
  }
}

// Même appel pour une action réservée aux utilisateurs connectés
export async function postApiWithToken(file, token, body) {
  if (!token) {
    return {
      success: false,
      message: t("common.notAuthenticated"),
    };
  }

  return await postApi(file, { ...body, token });
}
