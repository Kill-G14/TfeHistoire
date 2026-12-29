// Trouver la position (latitude/longitude) d'une adresse
import { countryCodes } from "./countries.js";

// Fonction pour géocoder une adresse (Nominatim OpenStreetMap)
// Cascade du plus précis au plus large : rue+cp+ville+pays -> cp+ville+pays -> ville+pays
// delay : pause en ms avant chaque requête, à utiliser pour localiser plusieurs adresses à la suite
// (Nominatim limite à 1 requête par seconde)
export async function geocodeAddress(address, city, postalCode, country, delay = 0) {
  const countrycodes = countryCodes[country] || "";

  const attempts = [
    { street: address, postalcode: postalCode, city, countrycodes },
    { postalcode: postalCode, city, countrycodes },
    { city, countrycodes },
  ];

  for (let i = 0; i < attempts.length; i++) {
    if (delay > 0) {
      await new Promise((resolve) => setTimeout(resolve, delay));
    }
    const coords = await tryGeocode(attempts[i]);
    if (coords) {
      return { success: true, precise: i === 0, ...coords };
    }
  }

  return { success: false, precise: false, latitude: null, longitude: null };
}

// Tente un géocodage structuré Nominatim avec les paramètres fournis
async function tryGeocode(params) {
  const query = new URLSearchParams({ format: "json", limit: "1" });
  if (params.street) query.set("street", params.street);
  if (params.city) query.set("city", params.city);
  if (params.postalcode) query.set("postalcode", params.postalcode);
  if (params.countrycodes) query.set("countrycodes", params.countrycodes);

  try {
    const response = await fetch(
      `https://nominatim.openstreetmap.org/search?${query.toString()}`,
    );
    const data = await response.json();

    if (data && data.length > 0) {
      return {
        latitude: parseFloat(data[0].lat),
        longitude: parseFloat(data[0].lon),
      };
    }
  } catch (error) {
    // Échec réseau : on laisse la tentative suivante prendre le relais
  }

  return null;
}
