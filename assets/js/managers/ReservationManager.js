// Manager pour la gestion des réservations
import { postApi, postApiWithToken } from "../utils/api.js";

const API_FILE = "reservationsApi.php";

class ReservationManager {
  // Créer une réservation
  async create(eventId, quantity = 1, token) {
    return await postApiWithToken(API_FILE, token, {
      action: "create",
      event_id: eventId,
      quantity,
    });
  }

  // Récupérer les réservations de l'utilisateur
  async getMyReservations(token) {
    return await postApiWithToken(API_FILE, token, {
      action: "getMyReservations",
    });
  }

  // Annuler une réservation
  async cancel(reservationId, token) {
    return await postApiWithToken(API_FILE, token, {
      action: "cancel",
      reservation_id: reservationId,
    });
  }
}

// Export d'une instance singleton
export default new ReservationManager();
