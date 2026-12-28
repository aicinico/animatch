import { useEffect, useState } from 'react';
import { Link } from 'react-router';
import { apiFetch } from '@/lib/auth';
import type { MyShelter } from '@/lib/shelter';

// Tells a shelter where its registration stands
function ShelterStatus() {
  const [shelter, setShelter] = useState<MyShelter | null>(null);

  useEffect(() => {
    async function loadShelter() {
      const response = await apiFetch('/api/me/shelter');
      if (response.ok) {
        setShelter(await response.json());
      }
    }

    loadShelter();
  }, []);

  if (shelter === null) return null;

  return (
    <section role="status" className="mb-4 rounded-md border p-3">
      {shelter.status === 'PENDING' && (
        <p>Votre refuge est en attente de validation par notre équipe.</p>
      )}
      {shelter.status === 'VALIDATED' && (
        <>
          <p>Votre refuge est validé.</p>
          <Link to="/mes-animaux" className="underline">
            Gérer mes animaux
          </Link>
        </>
      )}
      {shelter.status === 'REJECTED' && (
        <>
          <p>Votre inscription est refusée.</p>
          <p className="whitespace-pre-line">
            Motif : {shelter.rejectionReason}
          </p>
          <Link to="/mon-refuge" className="underline">
            Corriger ma fiche
          </Link>
        </>
      )}
    </section>
  );
}

export default ShelterStatus;
