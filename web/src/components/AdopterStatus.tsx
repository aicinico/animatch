import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { apiFetch } from '@/lib/auth';
import type { Profile } from '@/lib/profile';

// Invites an adopter to fill in their profile, then to complete it
function AdopterStatus() {
  const [view, setView] = useState<'loading' | 'missing' | 'filled'>('loading');
  const [completeness, setCompleteness] = useState(0);

  useEffect(() => {
    async function loadProfile() {
      const response = await apiFetch('/api/me/profile');
      if (response.ok) {
        const profile: Profile = await response.json();
        setCompleteness(profile.completeness);
        setView('filled');
      }
      if (response.status === 404) setView('missing');
    }

    loadProfile();
  }, []);

  if (view === 'loading') return null;

  return (
    <section role="status" className="mb-4 rounded-md border p-3">
      {view === 'missing' && (
        <p>Complétez votre profil pour pouvoir adopter.</p>
      )}
      {view === 'filled' && (
        <>
          <label htmlFor="completeness">
            Profil complet à {completeness} %
          </label>
          <progress
            id="completeness"
            value={completeness}
            max={100}
            className="my-2 block w-full"
          />
          {completeness < 100 && (
            <p>Complétez-le pour augmenter vos chances d'adopter.</p>
          )}
          <p>
            <Link to="/decouvrir" className="underline">
              Découvrir les animaux
            </Link>
          </p>
        </>
      )}
      <Link to="/mon-profil" className="underline">
        {view === 'missing' ? 'Compléter mon profil' : 'Modifier mon profil'}
      </Link>
    </section>
  );
}

export default AdopterStatus;
