import { useState } from 'react';
import { FormProvider, useForm } from 'react-hook-form';
import { Link } from 'react-router';
import ShelterFields from '@/components/ShelterFields';
import TextField from '@/components/TextField';
import { Button } from '@/components/ui/button';
import {
  showViolations,
  type Location,
  type ShelterFormValues,
  type Violation,
} from '@/lib/shelter';

type AccountType = 'adopter' | 'shelter';

// Shelter fields are only sent when "shelter" is chosen
type RegisterFormValues = Partial<ShelterFormValues> & {
  email: string;
  password: string;
};

const registerUrls: Record<AccountType, string> = {
  adopter: '/api/register/adopter',
  shelter: '/api/register/shelter',
};

function RegisterPage() {
  // A hidden field is forgotten: an adopter never sends shelter fields
  const form = useForm<RegisterFormValues>({ shouldUnregister: true });
  const {
    register,
    handleSubmit,
    setError,
    clearErrors,
    formState: { errors, isSubmitting },
  } = form;
  const [accountType, setAccountType] = useState<AccountType>('adopter');
  const [isRegistered, setIsRegistered] = useState(false);
  const [location, setLocation] = useState<Location | null>(null);

  function switchAccountType(type: AccountType) {
    setAccountType(type);
    clearErrors(); // errors of the other form no longer make sense
  }

  async function onSubmit(values: RegisterFormValues) {
    const payload =
      accountType === 'shelter' ? { ...values, ...location } : values;
    const response = await fetch(registerUrls[accountType], {
      method: 'POST',
      headers: { 'Content-Type': 'application/ld+json' },
      body: JSON.stringify(payload),
    });

    if (response.ok) {
      setIsRegistered(true);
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

  if (isRegistered) {
    return (
      <main className="mx-auto max-w-sm p-4">
        <h1 className="mb-6 text-2xl font-semibold">Compte créé</h1>
        <p className="mb-2">Un e-mail de confirmation vous a été envoyé.</p>
        {accountType === 'shelter' && (
          <p className="mb-2">
            Votre refuge sera visible une fois validé par notre équipe.
          </p>
        )}
        <p>
          Vous pouvez maintenant{' '}
          <Link to="/connexion" className="underline">
            vous connecter
          </Link>
          .
        </p>
      </main>
    );
  }

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">Inscription</h1>

      <div
        className="mb-6 grid grid-cols-2 gap-2"
        role="group"
        aria-label="Type de compte"
      >
        <Button
          type="button"
          variant={accountType === 'adopter' ? 'default' : 'outline'}
          aria-pressed={accountType === 'adopter'}
          onClick={() => switchAccountType('adopter')}
        >
          Je suis un adoptant
        </Button>
        <Button
          type="button"
          variant={accountType === 'shelter' ? 'default' : 'outline'}
          aria-pressed={accountType === 'shelter'}
          onClick={() => switchAccountType('shelter')}
        >
          Je suis un refuge
        </Button>
      </div>

      <FormProvider {...form}>
        <form
          onSubmit={handleSubmit(onSubmit)}
          noValidate
          className="flex flex-col gap-4"
        >
          <TextField
            id="email"
            label="Adresse e-mail"
            type="email"
            autoComplete="email"
            error={errors.email?.message}
            {...register('email')}
          />

          <TextField
            id="password"
            label="Mot de passe"
            type="password"
            autoComplete="new-password"
            error={errors.password?.message}
            {...register('password')}
          />

          {accountType === 'shelter' && (
            <ShelterFields onLocationChange={setLocation} />
          )}

          {errors.root && (
            <p role="alert" className="text-sm text-destructive">
              {errors.root.message}
            </p>
          )}

          <Button type="submit" disabled={isSubmitting}>
            Créer mon compte
          </Button>
        </form>
      </FormProvider>
    </main>
  );
}

export default RegisterPage;
