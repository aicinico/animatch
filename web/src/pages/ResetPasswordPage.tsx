import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link, useSearchParams } from 'react-router';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ResetPasswordFormValues = {
  password: string;
};

// One error returned by the API (HTTP 422)
type Violation = {
  propertyPath: string;
  message: string;
};

// The three possible states of the page
type Status = 'form' | 'done' | 'invalid-link';

function ResetPasswordPage() {
  // Reads "token" in the address: /nouveau-mot-de-passe?token=…
  const [searchParams] = useSearchParams();
  const token = searchParams.get('token') ?? '';
  const [status, setStatus] = useState<Status>('form');
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ResetPasswordFormValues>();

  async function onSubmit(values: ResetPasswordFormValues) {
    const response = await fetch('/api/reset-password', {
      method: 'POST',
      headers: { 'Content-Type': 'application/ld+json' },
      body: JSON.stringify({ token, password: values.password }),
    });

    if (response.ok) {
      setStatus('done');
      return;
    }

    // Wrong, expired or already used link
    if (response.status === 400) {
      setStatus('invalid-link');
      return;
    }

    // Password too short or too long: message under the field.
    // Missing token in the address: also treated as an invalid link.
    if (response.status === 422) {
      const body: { violations: Violation[] } = await response.json();
      const passwordError = body.violations.find(
        (violation) => violation.propertyPath === 'password',
      );
      if (passwordError) {
        setError('password', { message: passwordError.message });
      } else {
        setStatus('invalid-link');
      }
      return;
    }

    setError('root', {
      message: 'Une erreur est survenue. Réessayez plus tard.',
    });
  }

  if (status === 'done') {
    return (
      <main className="mx-auto max-w-sm p-4">
        <h1 className="mb-6 text-2xl font-semibold">Mot de passe modifié</h1>
        <p>
          Vous pouvez maintenant{' '}
          <Link to="/connexion" className="underline">
            vous connecter
          </Link>{' '}
          avec votre nouveau mot de passe.
        </p>
      </main>
    );
  }

  if (status === 'invalid-link') {
    return (
      <main className="mx-auto max-w-sm p-4">
        <h1 className="mb-6 text-2xl font-semibold">Lien invalide</h1>
        <p className="mb-4">Ce lien est invalide, a expiré ou a déjà servi.</p>
        <p>
          <Link to="/mot-de-passe-oublie" className="underline">
            Demander un nouveau lien
          </Link>
        </p>
      </main>
    );
  }

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">Nouveau mot de passe</h1>

      <form
        onSubmit={handleSubmit(onSubmit)}
        noValidate
        className="flex flex-col gap-4"
      >
        <div className="flex flex-col gap-2">
          <Label htmlFor="password">Nouveau mot de passe</Label>
          <Input
            id="password"
            type="password"
            autoComplete="new-password"
            aria-invalid={errors.password ? true : undefined}
            aria-describedby="password-error"
            {...register('password')}
          />
          {errors.password && (
            <p id="password-error" className="text-sm text-destructive">
              {errors.password.message}
            </p>
          )}
        </div>

        {errors.root && (
          <p role="alert" className="text-sm text-destructive">
            {errors.root.message}
          </p>
        )}

        <Button type="submit" disabled={isSubmitting}>
          Changer le mot de passe
        </Button>
      </form>
    </main>
  );
}

export default ResetPasswordPage;
