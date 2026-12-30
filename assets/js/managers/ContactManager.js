// Manager pour l'envoi des messages de contact
import { postApi } from "../utils/api.js";

class ContactManager {
  // Envoyer un message de contact
  async send(data) {
    return await postApi("contactApi.php", {
      action: "send",
      name: data.name,
      email: data.email,
      subject: data.subject,
      message: data.message,
    });
  }
}

export default new ContactManager();
