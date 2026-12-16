// One address suggested by the IGN Géoplateforme
export type AddressSuggestion = {
  label: string; // "12 Rue de Lille 59100 Roubaix"
  street: string;
  postalCode: string;
  city: string;
  latitude: number;
  longitude: number;
};

// Shape of the IGN answer (only what we use)
type IgnFeature = {
  geometry: { coordinates: [number, number] }; // [longitude, latitude]
  properties: { label: string; name: string; postcode: string; city: string };
};

// Asks the IGN for up to 5 addresses starting like `text`
export async function searchAddresses(
  text: string,
): Promise<AddressSuggestion[]> {
  const url = new URL('https://data.geopf.fr/geocodage/search');
  url.searchParams.set('q', text);
  url.searchParams.set('index', 'address');
  url.searchParams.set('autocomplete', '1');
  url.searchParams.set('limit', '5');

  try {
    const response = await fetch(url);
    if (!response.ok) return [];
    const body: { features: IgnFeature[] } = await response.json();
    return body.features.map((feature) => ({
      label: feature.properties.label,
      street: feature.properties.name,
      postalCode: feature.properties.postcode,
      city: feature.properties.city,
      longitude: feature.geometry.coordinates[0],
      latitude: feature.geometry.coordinates[1],
    }));
  } catch {
    return []; // IGN unreachable: no suggestions, the form still shows its errors
  }
}
