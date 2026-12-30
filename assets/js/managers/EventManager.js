// Manager pour la gestion des événements
import { helpers } from "../utils/helpers.js";
import { postApi, postApiWithToken } from "../utils/api.js";

const API_FILE = "eventsApi.php";

// Ajouter l'URL de l'image à l'événement reçu, ou à chacun de ceux de la liste
function withImages(result) {
  if (result.success && result.data) {
    result.data = Array.isArray(result.data)
      ? helpers.transformEvents(result.data)
      : helpers.transformEvent(result.data);
  }
  return result;
}

class EventManager {
  // Empreinte de la liste publique (très légère) : sert à savoir si un rechargement est utile
  async getFingerprint() {
    return await postApi(API_FILE, { action: "getFingerprint" });
  }

  // Récupérer tous les événements
  async getAll() {
    return withImages(await postApi(API_FILE, { action: "getAll" }));
  }

  // Récupérer un événement par ID
  async getById(eventId) {
    return withImages(
      await postApi(API_FILE, { action: "getById", id: eventId }),
    );
  }

  // Créer un événement (nécessite authentification)
  async create(eventData, token) {
    return withImages(
      await postApiWithToken(API_FILE, token, {
        action: "create",
        ...eventData,
      }),
    );
  }

  // Mettre à jour un événement (nécessite authentification)
  async update(eventId, eventData, token) {
    return withImages(
      await postApiWithToken(API_FILE, token, {
        action: "update",
        id: eventId,
        ...eventData,
      }),
    );
  }

  // Récupérer les événements créés par l'utilisateur connecté
  async getMyEvents(token) {
    return withImages(
      await postApiWithToken(API_FILE, token, { action: "getMyEvents" }),
    );
  }

  // Demander une modification de date/heure pour un événement
  async requestModification(eventId, newDate, newTime, newDescription, token) {
    return await postApiWithToken(API_FILE, token, {
      action: "requestModification",
      event_id: eventId,
      new_date: newDate,
      new_time: newTime,
      new_description: newDescription,
    });
  }

  // Demander la suppression d'un événement
  async requestDeletion(eventId, deletionMessage, token) {
    return await postApiWithToken(API_FILE, token, {
      action: "requestDeletion",
      event_id: eventId,
      deletion_message: deletionMessage,
    });
  }
}

export default new EventManager();
