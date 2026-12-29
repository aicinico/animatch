import { useState } from 'react';
import { useFormContext } from 'react-hook-form';
import AddressField from '@/components/AddressField';
import { Button } from '@/components/ui/button';
import { findCity } from '@/lib/geocoding';
import type { ProfileFormValues } from '@/lib/profile';

// Where the search starts: a place picked in the list, or the GPS position.
// Only the city is kept on screen, with its point.
// Must be placed inside a <FormProvider>.
function LocationField() {
  const {
    register,
    setValue,
    setError,
    clearErrors,
    formState: { errors },
  } = useFormContext<ProfileFormValues>();
  const [locating, setLocating] = useState(false);

  function setLocation(city: string, latitude: number, longitude: number) {
    setValue('city', city);
    setValue('latitude', latitude);
    setValue('longitude', longitude);
    clearErrors('city');
  }

  // Typing after a choice: the point no longer matches
  function forgetLocation() {
    setValue('latitude', null);
    setValue('longitude', null);
  }

  // The browser asks for permission the first time
  function locateMe() {
    setLocating(true);
    navigator.geolocation.getCurrentPosition(
      async ({ coords }) => {
        const city = await findCity(coords.latitude, coords.longitude);
        setLocation(city ?? 'Ma position', coords.latitude, coords.longitude);
        setLocating(false);
      },
      () => {
        setError('city', {
          message: 'Position indisponible. Saisissez plutôt une ville.',
        });
        setLocating(false);
      },
      { timeout: 10_000 }, // in milliseconds
    );
  }

  return (
    <div className="flex flex-col gap-2">
      <AddressField
        id="city"
        label="Où cherchez-vous ?"
        placeholder="Ville, code postal ou adresse"
        error={errors.city?.message}
        onSuggestionSelect={({ city, latitude, longitude }) =>
          setLocation(city, latitude, longitude)
        }
        {...register('city', {
          onChange: forgetLocation,
          validate: (_, values) =>
            values.latitude !== null ||
            'Choisissez un lieu dans la liste proposée.',
        })}
      />
      <Button
        type="button"
        variant="outline"
        disabled={locating}
        onClick={locateMe}
      >
        {locating ? 'Localisation…' : 'Utiliser ma position'}
      </Button>
    </div>
  );
}

export default LocationField;
