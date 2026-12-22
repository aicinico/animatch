import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { Link } from 'react-router';
import AddressField from '@/components/AddressField';
import TextField from '@/components/TextField';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { AddressSuggestion } from '@/lib/geocoding';

type AccountType = 'adopter' | 'shelter';

// GPS point of the chosen address, sent with a shelter registration
type Location = { latitude: number; longitude: number };

// Shelter fields are only sent when "shelter" is chosen
type RegisterFormValues = {
  email: string;
  password: string;
  name?: string;
  legalId?: string;
  street?: string;
  postalCode?: string;
  city?: string;
  phone?: string;
  description?: string;
};

// One error returned by the API (HTTP 422)
type Violation = {
  propertyPath: string;
  message: string;
};

const registerUrls: Record<AccountType, string> = {
  adopter: '/api/register/adopter',
  shelter: '/api/register/shelter',
};

function RegisterPage() {
  const {
    register,
    handleSubmit,
    setError,
    setValue,
    clearErrors,
    formState: { errors, isSubmitting },
    // A hidden field is forgotten: an adopter never sends shelter fields
  } = useForm<RegisterFormValues>({ shouldUnregister: true });
  const [accountType, setAccountType] = useState<AccountType>('adopter');
  const [isRegistered, setIsRegistered] = useState(false);
  const [location, setLocation] = useState<Location | null>(null);

  function switchAccountType(type: AccountType) {
    setAccountType(type);
    clearErrors(); // errors of the other form no longer make sense
  }

  // Click on a suggestion: fill the 3 fields and keep the point aside
  function selectAddress(suggestion: AddressSuggestion) {
    setValue('street', suggestion.street);
    setValue('postalCode', suggestion.postalCode);
    setValue('city', suggestion.city);
    setLocation({
      latitude: suggestion.latitude,
      longitude: suggestion.longitude,
    });
    clearErrors(['street', 'postalCode', 'city']);
  }

  // Typing in one of the 3 fields after the click: the point no longer matches
  const forgetLocation = () => setLocation(null);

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
      for (const violation of body.violations) {
        // A missing or wrong point is fixed in the address field
        const field = ['latitude', 'longitude'].includes(violation.propertyPath)
          ? 'street'
          : violation.propertyPath;
        setError(field as keyof RegisterFormValues, {
          message: violation.message,
        });
      }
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
          <>
            <TextField
              id="name"
              label="Nom du refuge"
              autoComplete="organization"
              error={errors.name?.message}
              {...register('name')}
            />

            <TextField
              id="legalId"
              label="SIRET ou RNA"
              error={errors.legalId?.message}
              {...register('legalId')}
            />

            <AddressField
              id="street"
              label="Adresse"
              error={errors.street?.message}
              onSuggestionSelect={selectAddress}
              {...register('street', { onChange: forgetLocation })}
            />

            <TextField
              id="postalCode"
              label="Code postal"
              inputMode="numeric"
              autoComplete="postal-code"
              error={errors.postalCode?.message}
              {...register('postalCode', { onChange: forgetLocation })}
            />

            <TextField
              id="city"
              label="Ville"
              autoComplete="address-level2"
              error={errors.city?.message}
              {...register('city', { onChange: forgetLocation })}
            />

            <TextField
              id="phone"
              label="Téléphone"
              type="tel"
              autoComplete="tel"
              error={errors.phone?.message}
              {...register('phone')}
            />

            <div className="flex flex-col gap-2">
              <Label htmlFor="description">Description (facultatif)</Label>
              <Textarea
                id="description"
                aria-invalid={errors.description ? true : undefined}
                aria-describedby="description-error"
                {...register('description')}
              />
              {errors.description && (
                <p id="description-error" className="text-sm text-destructive">
                  {errors.description.message}
                </p>
              )}
            </div>
          </>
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
    </main>
  );
}

export default RegisterPage;
