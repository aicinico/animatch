import { useEffect, useState } from 'react';
import { FormProvider, useForm } from 'react-hook-form';
import { Link } from 'react-router';
import ShelterFields from '@/components/ShelterFields';
import { Button } from '@/components/ui/button';
import { apiFetch } from '@/lib/auth';
import {
  showViolations,
  type Location,
  type MyShelter,
  type ShelterFormValues,
  type Violation,
} from '@/lib/shelter';

// Lets a rejected shelter correct its details and ask for a new review
function MyShelterPage() {
  const form = useForm<ShelterFormValues>();
  const {
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = form;
  const [view, setView] = useState<'loading' | 'form' | 'sent' | 'unavailable'>(
    'loading',
  );
  const [location, setLocation] = useState<Location | null>(null);
  const [reason, setReason] = useState('');

  // Once, when the page appears: fill the form with the current details
  useEffect(() => {
    let ignore = false; // a late answer must not erase what the user typed

    async function loadShelter() {
      const response = await apiFetch('/api/me/shelter');
      const shelter: MyShelter | null = response.ok
        ? await response.json()
        : null;
      if (ignore) return;
      if (shelter?.status !== 'REJECTED') {
        setView('unavailable');
        return;
      }

      reset({
        name: shelter.name,
        legalId: shelter.legalId,
        street: shelter.street,
        postalCode: shelter.postalCode,
        city: shelter.city,
        phone: shelter.phone,
        description: shelter.description ?? '',
      });
      setLocation({
        latitude: shelter.latitude,
        longitude: shelter.longitude,
      });
      setReason(shelter.rejectionReason ?? '');
      setView('form');
    }

    loadShelter();
    return () => {
      ignore = true;
    };
  }, [reset]);

  async function onSubmit(values: ShelterFormValues) {
    const response = await apiFetch('/api/me/shelter', {
      method: 'PUT',
      headers: { 'Content-Type': 'application/ld+json' },
      body: JSON.stringify({ ...values, ...location }),
    });

    if (response.ok) {
      setView('sent');
      return;
    }

    if (response.status === 422) {
      const body: { violations: Violation[] } = await response.json();
      showViolations(body.violations, setError);
      return;
    }

    setError('root', {
      message: 'Une erreur est survenue. Réessayez plus tard.',
    });
  }

  if (view === 'loading') return null;

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">Corriger ma fiche</h1>

      {view === 'form' && (
        <>
          <p className="mb-6 rounded-md border p-3 whitespace-pre-line">
            Motif du refus : {reason}
          </p>
          <FormProvider {...form}>
            <form
              onSubmit={handleSubmit(onSubmit)}
              noValidate
              className="flex flex-col gap-4"
            >
              <ShelterFields onLocationChange={setLocation} />

              {errors.root && (
                <p role="alert" className="text-sm text-destructive">
                  {errors.root.message}
                </p>
              )}

              <Button type="submit" disabled={isSubmitting}>
                Redemander une validation
              </Button>
            </form>
          </FormProvider>
        </>
      )}

      {view === 'sent' && (
        <p className="mb-4">
          Votre fiche est corrigée. Elle est de nouveau en attente de
          validation.
        </p>
      )}
      {view === 'unavailable' && (
        <p className="mb-4">
          Seul un refuge dont l'inscription est refusée peut corriger sa fiche.
        </p>
      )}
      {view !== 'form' && (
        <Link to="/" className="underline">
          Retour à l'accueil
        </Link>
      )}
    </main>
  );
}

export default MyShelterPage;
