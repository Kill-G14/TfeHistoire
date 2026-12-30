// Manager pour la gestion des événements côté admin
import { postAdminApi, postForm } from "../utils/api.js";

class EventManager {
  // Récupérer tous les événements
  async getAll(token) {
    return await postAdminApi("events", "getAll", token);
  }

  // Récupérer les événements en attente (admin)
  async getPending(token) {
    return await postAdminApi("events", "getPending", token);
  }

  // Approuver un événement (admin)
  async approve(eventId, token) {
    return await postAdminApi("events", "approve", token, { id: eventId });
  }

  // Rejeter un événement (admin)
  async reject(eventId, token) {
    return await postAdminApi("events", "reject", token, { id: eventId });
  }

  // Supprimer un événement (admin)
  async adminDelete(eventId, token) {
    return await postAdminApi("events", "delete", token, { id: eventId });
  }

  // Récupérer les modifications en attente
  async getPendingModifications(token) {
    return await postAdminApi("events", "getPendingModifications", token);
  }

  // Approuver une modification
  async approveModification(modificationId, token) {
    return await postAdminApi("events", "approveModification", token, {
      modification_id: modificationId,
    });
  }

  // Rejeter une modification
  async rejectModification(modificationId, reason, token) {
    return await postAdminApi("events", "rejectModification", token, {
      modification_id: modificationId,
      reason,
    });
  }

  // Récupérer les suppressions en attente
  async getPendingDeletions(token) {
    return await postAdminApi("events", "getPendingDeletions", token);
  }

  // Approuver une suppression
  async approveDeletion(eventId, adminMessage, token) {
    return await postAdminApi("events", "approveDeletion", token, {
      event_id: eventId,
      admin_message: adminMessage || null,
    });
  }

  // Rejeter une suppression
  async rejectDeletion(eventId, reason, token) {
    return await postAdminApi("events", "rejectDeletion", token, {
      event_id: eventId,
      reason,
    });
  }

  // Analyser un fichier d'événements sans rien enregistrer
  async previewImport(file, token) {
    return await postForm("importEventsApi.php", {
      action: "preview",
      file,
      token,
    });
  }

  // Importer les événements d'un fichier (status : "pending" ou "approved")
  // locations : positions trouvées à partir des adresses, par numéro de ligne
  async importEvents(file, status, locations, token) {
    return await postForm("importEventsApi.php", {
      action: "import",
      file,
      status,
      locations: JSON.stringify(locations),
      token,
    });
  }
}

// Export d'une instance singleton
export default new EventManager();
