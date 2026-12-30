// Manager pour la gestion des favoris
import { postApiWithToken } from "../utils/api.js";

const API_FILE = "favoritesApi.php";

class FavoriteManager {
  // Récupérer les favoris d'un utilisateur
  async getByUser(token) {
    return await postApiWithToken(API_FILE, token, { action: "getMyFavorites" });
  }

  // Récupérer les favoris avec détails des événements
  async getByUserWithDetails(token) {
    return await postApiWithToken(API_FILE, token, {
      action: "getMyFavoritesWithDetails",
    });
  }

  // Ajouter un événement aux favoris
  async add(eventId, token) {
    return await postApiWithToken(API_FILE, token, {
      action: "add",
      event_id: eventId,
    });
  }

  // Retirer un événement des favoris
  async remove(eventId, token) {
    return await postApiWithToken(API_FILE, token, {
      action: "remove",
      event_id: eventId,
    });
  }
}

export default new FavoriteManager();
