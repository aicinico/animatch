import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
  formatAge,
  SEX_LABELS,
  SPECIES_LABELS,
  type DiscoveredAnimal,
} from '@/lib/animal';

// An animal as an adopter discovers it. The API only sends animals with
// at least one photo.
function AnimalCard({ animal }: { animal: DiscoveredAnimal }) {
  const [photoIndex, setPhotoIndex] = useState(0);
  const photoCount = animal.photos.length;

  return (
    <article className="overflow-hidden rounded-2xl border">
      <img
        src={animal.photos[photoIndex].cardUrl}
        alt={
          photoCount > 1
            ? `${animal.name}, photo ${photoIndex + 1} sur ${photoCount}`
            : animal.name
        }
        className="aspect-4/5 w-full bg-muted object-cover"
      />

      {photoCount > 1 && (
        <div className="flex items-center justify-between px-4 pt-3 text-sm">
          <Button
            variant="outline"
            size="sm"
            disabled={photoIndex === 0}
            onClick={() => setPhotoIndex(photoIndex - 1)}
          >
            Photo précédente
          </Button>
          <Button
            variant="outline"
            size="sm"
            disabled={photoIndex === photoCount - 1}
            onClick={() => setPhotoIndex(photoIndex + 1)}
          >
            Photo suivante
          </Button>
        </div>
      )}

      <div className="flex flex-col gap-2 p-4">
        <h2 className="text-xl font-semibold">
          {animal.name}, {animal.birthDateApproximate && 'environ '}
          {formatAge(animal.birthDate)}
        </h2>
        <p>
          {SPECIES_LABELS[animal.species]} · {SEX_LABELS[animal.sex]} ·{' '}
          {animal.breed}
        </p>
        <p className="text-sm text-muted-foreground">
          {animal.shelterName}, {animal.city} ·{' '}
          {animal.distance < 1 ? 'moins de 1' : animal.distance} km
        </p>
        <p className="whitespace-pre-line">{animal.description}</p>
      </div>
    </article>
  );
}

export default AnimalCard;
