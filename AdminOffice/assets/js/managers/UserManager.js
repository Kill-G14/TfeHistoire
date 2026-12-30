// Manager pour la gestion des utilisateurs côté admin
import { postAdminApi } from "../utils/api.js";

class UserManager {
  // Récupérer tous les utilisateurs
  async getAll(token) {
    return await postAdminApi("users", "getAll", token);
  }

  // Mettre à jour les droits d'un utilisateur
  async updateRoles(userId, roles, token) {
    return await postAdminApi("users", "updateRoles", token, {
      id: userId,
      is_admin: roles.isAdmin,
      is_organizer: roles.isOrganizer,
      is_moderator: roles.isModerator,
    });
  }

  // Mettre à jour les informations d'un utilisateur (nom et email)
  async updateInfo(userId, name, email, token) {
    return await postAdminApi("users", "updateInfo", token, {
      id: userId,
      name,
      email,
    });
  }

  // Créer un utilisateur
  async create(name, email, password, token) {
    return await postAdminApi("users", "create", token, {
      name,
      email,
      password,
    });
  }

  // Supprimer un utilisateur
  async delete(userId, token) {
    return await postAdminApi("users", "delete", token, { id: userId });
  }
}

// Export d'une instance singleton
export default new UserManager();
