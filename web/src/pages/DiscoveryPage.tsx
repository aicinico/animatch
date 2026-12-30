import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import AnimalCard from '@/components/AnimalCard';
import { Button } from '@/components/ui/button';
import type { DiscoveredAnimal } from '@/lib/animal';
import { apiFetch } from '@/lib/auth';

// Shows the animals around the logged-in adopter, one at a time
function DiscoveryPage() {
  const [animals, setAnimals] = useState<DiscoveredAnimal[]>([]);
  const [position, setPosition] = useState(0);
  const [view, setView] = useState<'loading' | 'noProfile' | 'error' | 'ready'>(
    'loading',
  );

  // Once, when the page appears
  useEffect(() => {
    async function loadAnimals() {
      const response = await apiFetch('/api/me/discovery');
      if (response.ok) {
        const body: { member: DiscoveredAnimal[] } = await response.json();
        setAnimals(body.member);
        setView('ready');
      } else {
        // 409: the profile or the location is missing
        setView(response.status === 409 ? 'noProfile' : 'error');
      }
    }

    loadAnimals();
  }, []);

  // undefined after the last one
  const animal = animals.at(position);

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">Découvrir</h1>

      {view === 'noProfile' && (
        <p>
          Pour voir les animaux près de chez vous,{' '}
          <Link to="/mon-profil" className="underline">
            complétez votre profil
          </Link>
          .
        </p>
      )}

      {view === 'error' && (
        <p role="alert">
          Impossible d'afficher les animaux. Connectez-vous avec un compte
          adoptant.
        </p>
      )}

      {view === 'ready' && animal && (
        <>
          {/* key: a new animal is a new card, back to its first photo */}
          <AnimalCard key={animal.id} animal={animal} />
          <Button
            size="lg"
            className="mt-4 w-full"
            onClick={() => setPosition(position + 1)}
          >
            Animal suivant
          </Button>
        </>
      )}

      {view === 'ready' && !animal && (
        <p role="status">
          Plus d'animaux dans votre zone pour l'instant.{' '}
          <Link to="/mon-profil" className="underline">
            Élargir mon rayon de recherche
          </Link>
        </p>
      )}

      <p className="mt-6">
        <Link to="/" className="underline">
          Retour à l'accueil
        </Link>
      </p>
    </main>
  );
}

export default DiscoveryPage;
