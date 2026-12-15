import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link } from 'react-router';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type ForgotPasswordFormValues = {
  email: string;
};

// One error returned by the API (HTTP 422)
type Violation = {
  propertyPath: string;
  message: string;
};

function ForgotPasswordPage() {
  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ForgotPasswordFormValues>();
  const [isSent, setIsSent] = useState(false);

  async function onSubmit(values: ForgotPasswordFormValues) {
    const response = await fetch('/api/forgot-password', {
      method: 'POST',
      headers: { 'Content-Type': 'application/ld+json' },
      body: JSON.stringify(values),
    });

    if (response.ok) {
      setIsSent(true);
      return;
    }

    // Invalid e-mail format: message under the field
    if (response.status === 422) {
      const body: { violations: Violation[] } = await response.json();
      setError('email', { message: body.violations[0].message });
      return;
    }

    setError('root', {
      message: 'Une erreur est survenue. Réessayez plus tard.',
    });
  }

  // The API answers the same whether the account exists or not, so does the page
  if (isSent) {
    return (
      <main className="mx-auto max-w-sm p-4">
        <h1 className="mb-6 text-2xl font-semibold">Vérifiez vos e-mails</h1>
        <p className="mb-4">
          Si un compte existe avec cette adresse, un lien vous a été envoyé. Il
          est valable une heure.
        </p>
        <p>
          <Link to="/connexion" className="underline">
            Retour à la connexion
          </Link>
        </p>
      </main>
    );
  }

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">Mot de passe oublié</h1>

      <form
        onSubmit={handleSubmit(onSubmit)}
        noValidate
        className="flex flex-col gap-4"
      >
        <p className="text-sm">
          Indiquez votre adresse e-mail : nous vous enverrons un lien pour
          choisir un nouveau mot de passe.
        </p>

        <div className="flex flex-col gap-2">
          <Label htmlFor="email">Adresse e-mail</Label>
          <Input
            id="email"
            type="email"
            autoComplete="email"
            aria-invalid={errors.email ? true : undefined}
            aria-describedby="email-error"
            {...register('email')}
          />
          {errors.email && (
            <p id="email-error" className="text-sm text-destructive">
              {errors.email.message}
            </p>
          )}
        </div>

        {errors.root && (
          <p role="alert" className="text-sm text-destructive">
            {errors.root.message}
          </p>
        )}

        <Button type="submit" disabled={isSubmitting}>
          Envoyer le lien
        </Button>

        <p className="text-sm">
          <Link to="/connexion" className="underline">
            Retour à la connexion
          </Link>
        </p>
      </form>
    </main>
  );
}

export default ForgotPasswordPage;
