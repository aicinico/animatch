import { useEffect, useState } from 'react';
import { FormProvider, useForm, useWatch } from 'react-hook-form';
import { Link, useNavigate, useParams } from 'react-router';
import AnimalPhotos from '@/components/AnimalPhotos';
import DogFields from '@/components/DogFields';
import ScreeningFields from '@/components/ScreeningFields';
import SelectField from '@/components/SelectField';
import TextField from '@/components/TextField';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import {
  toFormValues,
  toPayload,
  type Animal,
  type AnimalFormValues,
} from '@/lib/animal';
import { apiFetch } from '@/lib/auth';
import { showViolations, type Violation } from '@/lib/shelter';

// Creates an animal (/mes-animaux/nouveau) or edits one (/mes-animaux/12)
function AnimalPage() {
  const { id } = useParams(); // absent when creating
  const navigate = useNavigate();
  const [view, setView] = useState<'loading' | 'form' | 'unavailable'>(
    id ? 'loading' : 'form',
  );
  const form = useForm<AnimalFormValues>({ defaultValues: toFormValues() });
  const {
    register,
    control,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = form;
  const species = useWatch({ control, name: 'species' });

  // When editing: fill the form with the current values
  useEffect(() => {
    if (!id) return;
    let ignore = false; // a late answer must not erase what the user typed

    async function loadAnimal() {
      const response = await apiFetch(`/api/me/animals/${id}`);
      const animal: Animal | null = response.ok ? await response.json() : null;
      if (ignore) return;
      if (animal) reset(toFormValues(animal));
      setView(animal ? 'form' : 'unavailable');
    }

    loadAnimal();
    return () => {
      ignore = true;
    };
  }, [id, reset]);

  async function onSubmit(values: AnimalFormValues) {
    const response = await apiFetch(
      id ? `/api/me/animals/${id}` : '/api/me/animals',
      {
        method: id ? 'PATCH' : 'POST',
        headers: {
          'Content-Type': id
            ? 'application/merge-patch+json'
            : 'application/ld+json',
        },
        body: JSON.stringify(toPayload(values)),
      },
    );

    if (response.ok) {
      const animal: Animal = await response.json();
      // After a creation: on to its own page, to add the photos
      navigate(id ? '/mes-animaux' : `/mes-animaux/${animal.id}`);
      return;
    }

    if (response.status === 422) {
      const body: { violations: Violation[] } = await response.json();
      showViolations(body.violations, setError);
      return;
    }

    setError('root', {
      message:
        response.status === 403
          ? 'Votre refuge doit être validé pour publier un animal.'
          : 'Une erreur est survenue. Réessayez plus tard.',
    });
  }

  if (view === 'loading') return null;

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">
        {id ? 'Modifier un animal' : 'Ajouter un animal'}
      </h1>

      {view === 'unavailable' && (
        <p role="alert">Cet animal est introuvable.</p>
      )}

      {id && view === 'form' && <AnimalPhotos animalId={id} />}

      {view === 'form' && (
        <FormProvider {...form}>
          <form
            onSubmit={handleSubmit(onSubmit)}
            noValidate
            className="flex flex-col gap-4"
          >
            <TextField
              id="name"
              label="Nom"
              maxLength={100}
              error={errors.name?.message}
              {...register('name')}
            />

            <SelectField
              id="species"
              label="Espèce"
              error={errors.species?.message}
              {...register('species', {
                required: "Choisissez l'espèce.",
              })}
            >
              <option value="">Choisir…</option>
              <option value="CAT">Chat</option>
              <option value="DOG">Chien</option>
            </SelectField>

            {species === 'DOG' && <DogFields />}

            <SelectField
              id="sex"
              label="Sexe"
              error={errors.sex?.message}
              {...register('sex', { required: 'Choisissez le sexe.' })}
            >
              <option value="">Choisir…</option>
              <option value="MALE">Mâle</option>
              <option value="FEMALE">Femelle</option>
            </SelectField>

            <TextField
              id="birthDate"
              label="Date de naissance"
              type="date"
              error={errors.birthDate?.message}
              {...register('birthDate', {
                required: 'Indiquez la date de naissance.',
              })}
            />

            <label className="flex items-center gap-2">
              <input type="checkbox" {...register('birthDateApproximate')} />
              Date approximative
            </label>

            <TextField
              id="breed"
              label="Race ou apparence"
              maxLength={100}
              error={errors.breed?.message}
              {...register('breed')}
            />

            <div className="flex flex-col gap-2">
              <Label htmlFor="description">Description</Label>
              <Textarea
                id="description"
                maxLength={2000}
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

            <label className="flex items-center gap-2">
              <input type="checkbox" {...register('sterilized')} />
              Stérilisé
            </label>

            <label className="flex items-center gap-2">
              <input type="checkbox" {...register('vaccinated')} />
              Vacciné
            </label>

            <SelectField
              id="identification"
              label="Identification"
              {...register('identification')}
            >
              <option value="">Non identifié</option>
              <option value="CHIP">Puce</option>
              <option value="TATTOO">Tatouage</option>
            </SelectField>

            <SelectField
              id="goodWithCats"
              label="Entente avec les chats"
              {...register('goodWithCats')}
            >
              <option value="unknown">Je ne sais pas</option>
              <option value="yes">Oui</option>
              <option value="no">Non</option>
            </SelectField>

            <SelectField
              id="goodWithDogs"
              label="Entente avec les chiens"
              {...register('goodWithDogs')}
            >
              <option value="unknown">Je ne sais pas</option>
              <option value="yes">Oui</option>
              <option value="no">Non</option>
            </SelectField>

            <SelectField
              id="goodWithChildren"
              label="Entente avec les enfants"
              {...register('goodWithChildren')}
            >
              <option value="unknown">Je ne sais pas</option>
              <option value="yes">Oui</option>
              <option value="no">Non</option>
            </SelectField>

            <div className="flex flex-col gap-2">
              <Label htmlFor="specialNeeds">
                Besoins particuliers (facultatif)
              </Label>
              <Textarea
                id="specialNeeds"
                maxLength={1000}
                aria-invalid={errors.specialNeeds ? true : undefined}
                aria-describedby="specialNeeds-error"
                {...register('specialNeeds')}
              />
              {errors.specialNeeds && (
                <p id="specialNeeds-error" className="text-sm text-destructive">
                  {errors.specialNeeds.message}
                </p>
              )}
            </div>

            <TextField
              id="adoptionFee"
              label="Frais d'adoption (en euros)"
              inputMode="numeric"
              error={errors.adoptionFee?.message}
              {...register('adoptionFee', {
                required: "Indiquez les frais d'adoption.",
                pattern: {
                  value: /^\d+$/,
                  message: 'Indiquez un nombre entier.',
                },
                max: { value: 2000, message: 'Le maximum est de 2000 €.' },
              })}
            />

            <TextField
              id="fosterCare"
              label="Famille d'accueil (facultatif)"
              maxLength={255}
              placeholder="Par exemple : vers Lyon 7e"
              error={errors.fosterCare?.message}
              {...register('fosterCare')}
            />

            <ScreeningFields />

            {errors.root && (
              <p role="alert" className="text-sm text-destructive">
                {errors.root.message}
              </p>
            )}

            <Button type="submit" disabled={isSubmitting}>
              Enregistrer
            </Button>
          </form>
        </FormProvider>
      )}

      <p className="mt-6">
        <Link to="/mes-animaux" className="underline">
          Retour à mes animaux
        </Link>
      </p>
    </main>
  );
}

export default AnimalPage;
