import { useFormContext } from 'react-hook-form';
import AddressField from '@/components/AddressField';
import TextField from '@/components/TextField';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { AddressSuggestion } from '@/lib/geocoding';
import type { Location, ShelterFormValues } from '@/lib/shelter';

type ShelterFieldsProps = {
  // Called with null when the point no longer matches the address
  onLocationChange: (location: Location | null) => void;
};

// Fields of a shelter, shared by the registration and the correction.
// Must be placed inside a <FormProvider>.
function ShelterFields({ onLocationChange }: ShelterFieldsProps) {
  const {
    register,
    setValue,
    clearErrors,
    formState: { errors },
  } = useFormContext<ShelterFormValues>();

  // Click on a suggestion: fill the 3 fields and keep the point aside
  function selectAddress(suggestion: AddressSuggestion) {
    setValue('street', suggestion.street);
    setValue('postalCode', suggestion.postalCode);
    setValue('city', suggestion.city);
    onLocationChange({
      latitude: suggestion.latitude,
      longitude: suggestion.longitude,
    });
    clearErrors(['street', 'postalCode', 'city']);
  }

  // Typing in one of the 3 fields after the click: the point no longer matches
  const forgetLocation = () => onLocationChange(null);

  return (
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
  );
}

export default ShelterFields;
