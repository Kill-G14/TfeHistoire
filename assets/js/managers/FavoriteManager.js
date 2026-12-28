// Manager pour la gestion des favoris
import { config } from "../config.js";
import { t } from "../utils/i18n.js";

class FavoriteManager {
  constructor() {
    this.apiUrl = config.API_URL;
  }

  // Récupérer les favoris d'un utilisateur
  async getByUser(token) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/favoritesApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "getMyFavorites",
          token: token,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Récupérer les favoris avec détails des événements
  async getByUserWithDetails(token) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/favoritesApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "getMyFavoritesWithDetails",
          token: token,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Ajouter un événement aux favoris
  async add(eventId, token) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/favoritesApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "add",
          token: token,
          event_id: eventId,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Retirer un événement des favoris
  async remove(eventId, token) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/favoritesApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "remove",
          token: token,
          event_id: eventId,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }

  // Vérifier si un événement est dans les favoris
  async isFavorite(eventId, token) {
    if (!token) {
      return {
        success: false,
        message: t("common.notAuthenticated"),
      };
    }

    try {
      const response = await fetch(`${this.apiUrl}/favoritesApi.php`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
        },
        body: JSON.stringify({
          action: "isFavorite",
          token: token,
          event_id: eventId,
        }),
      });

      return await response.json();
    } catch (error) {
      return {
        success: false,
        message: t("common.serverError"),
      };
    }
  }
}

export default new FavoriteManager();
