import { useState, type ChangeEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { apiFetch } from '@/lib/auth';
import { PHOTO_TYPES, uploadPhoto } from '@/lib/photo';
import type { Profile } from '@/lib/profile';

const PHOTO_URL = '/api/me/profile/photo';

// Photo of an existing profile. Each change is saved right away.
function ProfilePhoto({ initialPhoto }: { initialPhoto: Profile['photo'] }) {
  const [photo, setPhoto] = useState(initialPhoto);
  const [error, setError] = useState('');
  const [isBusy, setIsBusy] = useState(false);

  async function changePhoto(event: ChangeEvent<HTMLInputElement>) {
    const input = event.target;
    const file = input.files?.[0];
    if (!file) return;

    setError('');
    setIsBusy(true);
    const message = await uploadPhoto(PHOTO_URL, file);
    input.value = ''; // allows choosing the same file again
    if (message === null) {
      const response = await apiFetch('/api/me/profile');
      if (response.ok) setPhoto(((await response.json()) as Profile).photo);
    } else {
      setError(message);
    }
    setIsBusy(false);
  }

  async function removePhoto() {
    if (!window.confirm('Supprimer votre photo ?')) return;

    setError('');
    setIsBusy(true);
    const response = await apiFetch(PHOTO_URL, { method: 'DELETE' });
    if (response.ok) {
      setPhoto(null);
    } else {
      setError("La photo n'a pas pu être supprimée.");
    }
    setIsBusy(false);
  }

  return (
    <section className="mb-6 flex flex-col gap-3" aria-busy={isBusy}>
      {photo && (
        <div className="flex items-center gap-4">
          <img
            src={photo.thumbUrl}
            alt="Votre photo de profil"
            className="size-24 rounded-full object-cover"
          />
          <Button
            type="button"
            variant="outline"
            size="sm"
            disabled={isBusy}
            onClick={removePhoto}
          >
            Supprimer la photo
          </Button>
        </div>
      )}

      <Label htmlFor="photo">
        {photo ? 'Changer de photo' : 'Votre photo (facultatif)'}
      </Label>
      <input
        id="photo"
        type="file"
        accept={PHOTO_TYPES}
        disabled={isBusy}
        onChange={changePhoto}
        aria-describedby="photo-help"
        className="text-sm file:mr-2 file:rounded-lg file:border file:border-input file:px-2.5 file:py-1"
      />
      <p id="photo-help" className="text-sm text-muted-foreground">
        10 Mo maximum. Elle est enregistrée tout de suite.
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

export default ProfilePhoto;
