// Manager pour la gestion des messages de contact côté admin
import { postAdminApi } from "../utils/api.js";

class ContactMessageManager {
  // Récupérer tous les messages de contact
  async getAll(token) {
    return await postAdminApi("contact_messages", "getAll", token);
  }

  // Marquer un message comme traité
  async markAsTreated(messageId, token) {
    return await postAdminApi("contact_messages", "markAsTreated", token, {
      id: messageId,
    });
  }

  // Supprimer un message traité
  async delete(messageId, token) {
    return await postAdminApi("contact_messages", "delete", token, {
      id: messageId,
    });
  }
}

// Export d'une instance singleton
export default new ContactMessageManager();
