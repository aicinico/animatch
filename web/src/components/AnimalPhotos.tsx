import { useEffect, useState, type ChangeEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import type { Animal, AnimalPhoto } from '@/lib/animal';
import { apiFetch } from '@/lib/auth';

const MAX_FILE_SIZE = 10 * 1024 * 1024; // same limit as the API

async function fetchPhotos(url: string): Promise<AnimalPhoto[]> {
  const response = await apiFetch(url);
  if (!response.ok) return [];
  const animal: Animal = await response.json();
  return animal.photos;
}

// Photos of an existing animal. Each change is saved right away.
function AnimalPhotos({ animalId }: { animalId: string }) {
  const [photos, setPhotos] = useState<AnimalPhoto[]>([]);
  const [error, setError] = useState('');
  const [isBusy, setIsBusy] = useState(false);
  const url = `/api/me/animals/${animalId}`;

  // Once, when the page appears
  useEffect(() => {
    let ignore = false;

    async function loadPhotos() {
      const loaded = await fetchPhotos(url);
      if (!ignore) setPhotos(loaded);
    }

    loadPhotos();
    return () => {
      ignore = true;
    };
  }, [url]);

  // Returns an error message, or null when the photo is saved
  async function sendPhoto(file: File): Promise<string | null> {
    if (file.size > MAX_FILE_SIZE) {
      return 'Choisissez une photo de 10 Mo maximum.';
    }

    // No Content-Type header: the browser sets it for a FormData
    const body = new FormData();
    body.append('photo', file);
    const response = await apiFetch(`${url}/photos`, { method: 'POST', body });

    if (response.ok) return null;
    if (response.status === 422) return (await response.json()).message;
    return "La photo n'a pas pu être envoyée.";
  }

  async function addPhotos(event: ChangeEvent<HTMLInputElement>) {
    const input = event.target;
    setError('');
    setIsBusy(true);

    // One at a time: the API resizes each photo while we wait
    for (const file of input.files ?? []) {
      const message = await sendPhoto(file);
      if (message !== null) {
        setError(`${file.name} : ${message}`);
        break;
      }
    }

    input.value = ''; // allows choosing the same file again
    setPhotos(await fetchPhotos(url));
    setIsBusy(false);
  }

  async function removePhoto(photo: AnimalPhoto) {
    if (!window.confirm('Supprimer cette photo ?')) return;

    setError('');
    setIsBusy(true);
    const response = await apiFetch(`${url}/photos/${photo.id}`, {
      method: 'DELETE',
    });
    if (!response.ok) setError("La photo n'a pas pu être supprimée.");
    setPhotos(await fetchPhotos(url));
    setIsBusy(false);
  }

  return (
    <section className="mb-6 flex flex-col gap-3" aria-busy={isBusy}>
      <h2 className="font-medium">Photos</h2>

      {photos.length > 0 && (
        <ul className="grid grid-cols-3 gap-2">
          {photos.map((photo, index) => (
            <li key={photo.id} className="flex flex-col gap-1">
              <img
                src={photo.thumbUrl}
                alt={index === 0 ? 'Photo principale' : `Photo ${index + 1}`}
                className="aspect-square w-full rounded-md object-cover"
              />
              {index === 0 && <p className="text-xs">Photo principale</p>}
              <Button
                type="button"
                variant="outline"
                size="sm"
                className="mt-auto"
                disabled={isBusy}
                aria-label={`Supprimer la photo ${index + 1}`}
                onClick={() => removePhoto(photo)}
              >
                Supprimer
              </Button>
            </li>
          ))}
        </ul>
      )}

      <Label htmlFor="photos">Ajouter des photos</Label>
      <input
        id="photos"
        type="file"
        multiple
        accept="image/jpeg,image/png,image/webp"
        disabled={isBusy}
        onChange={addPhotos}
        aria-describedby="photos-help"
        className="text-sm file:mr-2 file:rounded-lg file:border file:border-input file:px-2.5 file:py-1"
      />
      <p id="photos-help" className="text-sm text-muted-foreground">
        6 photos maximum, 10 Mo chacune. Elles sont enregistrées tout de suite.
      </p>
      {isBusy && (
        <p role="status" className="text-sm">
          Enregistrement…
        </p>
      )}
      {error && (
        <p role="alert" className="text-sm text-destructive">
          {error}
        </p>
      )}
    </section>
  );
}

export default AnimalPhotos;
