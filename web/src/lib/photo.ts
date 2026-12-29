import { apiFetch } from '@/lib/auth';

const MAX_FILE_SIZE = 10 * 1024 * 1024; // same limit as the API

// What the API accepts
export const PHOTO_TYPES = 'image/jpeg,image/png,image/webp';

// Returns an error message, or null when the photo is saved
export async function uploadPhoto(
  url: string,
  file: File,
): Promise<string | null> {
  if (file.size > MAX_FILE_SIZE) {
    return 'Choisissez une photo de 10 Mo maximum.';
  }

  // No Content-Type header: the browser sets it for a FormData
  const body = new FormData();
  body.append('photo', file);
  const response = await apiFetch(url, { method: 'POST', body });

  if (response.ok) return null;
  if (response.status === 422) return (await response.json()).message;
  return "La photo n'a pas pu être envoyée.";
}
