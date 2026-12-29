import { useEffect, useState } from 'react';
import { FormProvider, useForm, useWatch } from 'react-hook-form';
import { Link, useNavigate } from 'react-router';
import LocationField from '@/components/LocationField';
import ProfilePhoto from '@/components/ProfilePhoto';
import SelectField from '@/components/SelectField';
import TextField from '@/components/TextField';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { apiFetch } from '@/lib/auth';
import {
  EMPTY_PROFILE,
  toFormValues,
  toPayload,
  type Profile,
  type ProfileFormValues,
} from '@/lib/profile';
import { showViolations, type Violation } from '@/lib/shelter';

const PETS = [
  { value: 'NONE', label: 'Aucun' },
  { value: 'CAT', label: 'Chat(s)' },
  { value: 'DOG', label: 'Chien(s)' },
  { value: 'OTHER', label: 'Autres animaux' },
];

// Lets an adopter describe their home. Same page to create and to edit
function MyProfilePage() {
  const navigate = useNavigate();
  const [view, setView] = useState<'loading' | 'form' | 'unavailable'>(
    'loading',
  );
  const [savedProfile, setSavedProfile] = useState<Profile | null>(null);
  const form = useForm<ProfileFormValues>({ defaultValues: EMPTY_PROFILE });
  const {
    register,
    control,
    handleSubmit,
    reset,
    setError,
    formState: { errors, isSubmitting },
  } = form;
  const lookingFor = useWatch({ control, name: 'lookingFor' });

  // Once, when the page appears: fill the form with the current profile
  useEffect(() => {
    let ignore = false; // a late answer must not erase what the user typed

    async function loadProfile() {
      const response = await apiFetch('/api/me/profile');
      const profile: Profile | null = response.ok
        ? await response.json()
        : null;
      if (ignore) return;
      if (profile) reset(toFormValues(profile));
      setSavedProfile(profile);
      // 404 = not filled in yet: show an empty form.
      // Any other error: no form, so that nothing gets overwritten
      setView(profile || response.status === 404 ? 'form' : 'unavailable');
    }

    loadProfile();
    return () => {
      ignore = true;
    };
  }, [reset]);

  async function onSubmit(values: ProfileFormValues) {
    const response = await apiFetch('/api/me/profile', {
      method: 'PATCH',
      headers: { 'Content-Type': 'application/merge-patch+json' },
      body: JSON.stringify(toPayload(values)),
    });

    if (response.ok) {
      navigate('/');
      return;
    }

    if (response.status === 422) {
      const body: { violations: Violation[] } = await response.json();
      showViolations(body.violations, setError, 'city');
      return;
    }

    setError('root', {
      message: 'Une erreur est survenue. Réessayez plus tard.',
    });
  }

  if (view === 'loading') return null;

  return (
    <main className="mx-auto max-w-sm p-4">
      <h1 className="mb-6 text-2xl font-semibold">Mon profil</h1>

      {view === 'unavailable' && (
        <p role="alert">Votre profil n'est pas disponible.</p>
      )}

      {/* The API needs an existing profile to attach the photo to */}
      {savedProfile && <ProfilePhoto initialPhoto={savedProfile.photo} />}

      {view === 'form' && (
        <FormProvider {...form}>
          <form
            onSubmit={handleSubmit(onSubmit)}
            noValidate
            className="flex flex-col gap-4"
          >
            <TextField
              id="firstName"
              label="Prénom"
              autoComplete="given-name"
              maxLength={50}
              error={errors.firstName?.message}
              {...register('firstName', { required: 'Indiquez votre prénom.' })}
            />

            <SelectField
              id="lookingFor"
              label="Je cherche"
              error={errors.lookingFor?.message}
              {...register('lookingFor', {
                required: "Choisissez l'espèce recherchée.",
              })}
            >
              <option value="">Choisir…</option>
              <option value="CAT">Un chat</option>
              <option value="DOG">Un chien</option>
              <option value="BOTH">Un chat ou un chien</option>
            </SelectField>

            {(lookingFor === 'DOG' || lookingFor === 'BOTH') && (
              <SelectField
                id="dailyAbsence"
                label="Temps d'absence par jour"
                error={errors.dailyAbsence?.message}
                {...register('dailyAbsence', {
                  required: "Indiquez votre temps d'absence.",
                })}
              >
                <option value="">Choisir…</option>
                <option value="UNDER_4H">Moins de 4 h</option>
                <option value="FROM_4H_TO_6H">De 4 à 6 h</option>
                <option value="FROM_6H_TO_8H">De 6 à 8 h</option>
                <option value="OVER_8H">Plus de 8 h</option>
              </SelectField>
            )}

            <LocationField />

            <SelectField
              id="searchRadius"
              label="Rayon de recherche"
              error={errors.searchRadius?.message}
              {...register('searchRadius')}
            >
              <option value="10">10 km</option>
              <option value="25">25 km</option>
              <option value="50">50 km</option>
              <option value="100">100 km</option>
              <option value="200">200 km</option>
            </SelectField>

            <SelectField
              id="housing"
              label="Logement"
              error={errors.housing?.message}
              {...register('housing', {
                required: 'Choisissez votre type de logement.',
              })}
            >
              <option value="">Choisir…</option>
              <option value="APARTMENT">Appartement</option>
              <option value="HOUSE">Maison</option>
            </SelectField>

            <SelectField
              id="outdoor"
              label="Extérieur"
              error={errors.outdoor?.message}
              {...register('outdoor', {
                required: 'Indiquez votre extérieur.',
              })}
            >
              <option value="">Choisir…</option>
              <option value="NONE">Aucun</option>
              <option value="BALCONY">Balcon</option>
              <option value="GARDEN">Jardin</option>
            </SelectField>

            <SelectField
              id="hasChildren"
              label="Enfants à la maison"
              error={errors.hasChildren?.message}
              {...register('hasChildren', {
                required: 'Indiquez si des enfants vivent chez vous.',
              })}
            >
              <option value="">Choisir…</option>
              <option value="yes">Oui</option>
              <option value="no">Non</option>
            </SelectField>

            <fieldset
              className="flex flex-col gap-2"
              aria-describedby="pets-error"
            >
              <legend className="mb-2 text-sm font-medium">
                Animaux déjà présents
              </legend>
              {/* Same name for all: the checked values form a list */}
              {PETS.map(({ value, label }) => (
                <label key={value} className="flex items-center gap-2">
                  <input
                    type="checkbox"
                    value={value}
                    {...register('pets', {
                      required: 'Cochez au moins une réponse.',
                    })}
                  />
                  {label}
                </label>
              ))}
              {errors.pets && (
                <p id="pets-error" className="text-sm text-destructive">
                  {errors.pets.message}
                </p>
              )}
            </fieldset>

            <div className="flex flex-col gap-2">
              <Label htmlFor="experience">
                Votre expérience avec les animaux (facultatif)
              </Label>
              <Textarea
                id="experience"
                maxLength={500}
                aria-invalid={errors.experience ? true : undefined}
                aria-describedby="experience-error"
                {...register('experience')}
              />
              {errors.experience && (
                <p id="experience-error" className="text-sm text-destructive">
                  {errors.experience.message}
                </p>
              )}
            </div>

            <div className="flex flex-col gap-2">
              <Label htmlFor="introduction">
                Votre présentation (facultatif)
              </Label>
              <Textarea
                id="introduction"
                maxLength={1000}
                aria-invalid={errors.introduction ? true : undefined}
                aria-describedby="introduction-error"
                {...register('introduction')}
              />
              {errors.introduction && (
                <p id="introduction-error" className="text-sm text-destructive">
                  {errors.introduction.message}
                </p>
              )}
            </div>

            <div className="flex flex-col gap-2">
              <label className="flex items-center gap-2">
                <input
                  type="checkbox"
                  aria-describedby="adult-error"
                  {...register('adult', {
                    required: 'Vous devez être majeur pour adopter.',
                  })}
                />
                Je confirme être majeur
              </label>
              {errors.adult && (
                <p id="adult-error" className="text-sm text-destructive">
                  {errors.adult.message}
                </p>
              )}
            </div>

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
        <Link to="/" className="underline">
          Retour à l'accueil
        </Link>
      </p>
    </main>
  );
}

export default MyProfilePage;
