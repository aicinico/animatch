import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import {
  formatAge,
  SPECIES_LABELS,
  STATUS_LABELS,
  type Animal,
} from '@/lib/animal';
import { apiFetch } from '@/lib/auth';

// The animals published by the logged-in shelter
function MyAnimalsPage() {
  const [animals, setAnimals] = useState<Animal[] | null>(null);
  const [hasError, setHasError] = useState(false);

  // Once, when the page appears
  useEffect(() => {
    async function loadAnimals() {
      const response = await apiFetch('/api/me/animals');
      if (!response.ok) {
        setHasError(true);
        return;
      }
      const body: { member: Animal[] } = await response.json();
      setAnimals(body.member);
    }

    loadAnimals();
  }, []);

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">Mes animaux</h1>

      {hasError && (
        <p role="alert">
          Impossible d'afficher vos animaux. Connectez-vous avec un compte
          refuge.
        </p>
      )}

      {animals && (
        <>
          <Link to="/mes-animaux/nouveau" className="underline">
            Ajouter un animal
          </Link>
          {animals.length === 0 && (
            <p className="mt-4">Aucun animal pour l'instant.</p>
          )}
          <ul className="mt-4 flex flex-col gap-2">
            {animals.map((animal) => (
              <li
                key={animal.id}
                className="flex items-center gap-3 rounded-md border p-3"
              >
                {animal.photos.length > 0 ? (
                  <img
                    src={animal.photos[0].thumbUrl}
                    alt=""
                    className="size-16 rounded-md object-cover"
                  />
                ) : (
                  <p className="flex size-16 items-center rounded-md border text-center text-xs">
                    Pas de photo
                  </p>
                )}
                <div>
                  <Link
                    to={`/mes-animaux/${animal.id}`}
                    className="font-medium underline"
                  >
                    {animal.name}
                  </Link>
                  <p>
                    {SPECIES_LABELS[animal.species]} ·{' '}
                    {formatAge(animal.birthDate)} ·{' '}
                    {STATUS_LABELS[animal.status]}
                  </p>
                </div>
              </li>
            ))}
          </ul>
        </>
      )}

      <p className="mt-6">
        <Link to="/" className="underline">
          Retour à l'accueil
        </Link>
      </p>
    </main>
  );
}

export default MyAnimalsPage;
