import { useEffect, useState } from 'react';
import { Link, useLocation } from 'react-router';

// The three moments of the page
type Status = 'pending' | 'verified' | 'failed';

function VerifyEmailPage() {
  // Everything after the "?" in the link, "?" included, untouched
  const { search } = useLocation();
  const [status, setStatus] = useState<Status>('pending');

  // Once, when the page appears: send the signed link to the API
  useEffect(() => {
    async function verify() {
      try {
        const response = await fetch(`/api/verify-email${search}`, {
          method: 'POST',
        });
        setStatus(response.ok ? 'verified' : 'failed');
      } catch {
        setStatus('failed'); // the API could not be reached
      }
    }

    verify();
  }, [search]);

  return (
    <main className="mx-auto max-w-sm p-4">
      {status === 'pending' && <p>Vérification en cours…</p>}

      {status === 'verified' && (
        <>
          <h1 className="mb-6 text-2xl font-semibold">Adresse confirmée</h1>
          <p>Merci ! Votre adresse e-mail est vérifiée.</p>
        </>
      )}

      {status === 'failed' && (
        <>
          <h1 className="mb-6 text-2xl font-semibold">Lien invalide</h1>
          <p>Ce lien est invalide ou a expiré.</p>
        </>
      )}

      <p className="mt-4">
        <Link to="/" className="underline">
          Retour à l'accueil
        </Link>
      </p>
    </main>
  );
}

export default VerifyEmailPage;
