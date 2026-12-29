import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { apiFetch } from '@/lib/auth';

// Invites an adopter to fill in their profile, or to edit it
function AdopterStatus() {
  const [view, setView] = useState<'loading' | 'missing' | 'filled'>('loading');

  useEffect(() => {
    async function loadProfile() {
      const response = await apiFetch('/api/me/profile');
      if (response.ok) setView('filled');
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
      <Link to="/mon-profil" className="underline">
        {view === 'missing' ? 'Compléter mon profil' : 'Modifier mon profil'}
      </Link>
    </section>
  );
}

export default AdopterStatus;
