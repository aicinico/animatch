import { useFormContext, useWatch } from 'react-hook-form';
import SelectField from '@/components/SelectField';
import type { AnimalFormValues } from '@/lib/animal';

// Criteria that reject an application automatically.
// Must be placed inside a <FormProvider>.
function ScreeningFields() {
  const { register, control } = useFormContext<AnimalFormValues>();
  const species = useWatch({ control, name: 'species' });

  return (
    <fieldset className="flex flex-col gap-4 rounded-md border p-3">
      <legend className="px-1 font-medium">Critères de tri</legend>

      <p className="text-sm">
        Les candidatures qui ne respectent pas ces critères seront refusées
        automatiquement.
      </p>

      <SelectField
        id="requiredOutdoor"
        label="Extérieur exigé"
        {...register('requiredOutdoor')}
      >
        <option value="NONE">Aucune exigence</option>
        <option value="BALCONY">Balcon minimum</option>
        <option value="GARDEN">Jardin</option>
      </SelectField>

      <SelectField
        id="requiredHousing"
        label="Logement accepté"
        {...register('requiredHousing')}
      >
        <option value="">Appartement ou maison</option>
        <option value="APARTMENT">Appartement uniquement</option>
        <option value="HOUSE">Maison uniquement</option>
      </SelectField>

      {species === 'DOG' && (
        <SelectField
          id="maxAbsence"
          label="Absence maximum par jour"
          {...register('maxAbsence')}
        >
          <option value="">Pas de limite</option>
          <option value="UNDER_4H">4 h</option>
          <option value="FROM_4H_TO_6H">6 h</option>
          <option value="FROM_6H_TO_8H">8 h</option>
        </SelectField>
      )}

      <label className="flex items-center gap-2">
        <input type="checkbox" {...register('rejectChildren')} />
        Refuser les foyers avec enfants
      </label>

      <label className="flex items-center gap-2">
        <input type="checkbox" {...register('rejectCats')} />
        Refuser les foyers avec chats
      </label>

      <label className="flex items-center gap-2">
        <input type="checkbox" {...register('rejectDogs')} />
        Refuser les foyers avec chiens
      </label>
    </fieldset>
  );
}

export default ScreeningFields;
