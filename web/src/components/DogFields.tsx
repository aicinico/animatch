import { useFormContext, useWatch } from 'react-hook-form';
import SelectField from '@/components/SelectField';
import type { AnimalFormValues } from '@/lib/animal';

// Fields of an animal shown for dogs only.
// Must be placed inside a <FormProvider>.
function DogFields() {
  const {
    register,
    control,
    formState: { errors },
  } = useFormContext<AnimalFormValues>();
  const category = useWatch({ control, name: 'dogCategory' });

  return (
    <fieldset className="flex flex-col gap-4 rounded-md border p-3">
      <legend className="px-1 font-medium">Pour un chien</legend>

      <SelectField
        id="size"
        label="Gabarit"
        error={errors.size?.message}
        {...register('size')}
      >
        <option value="">Choisir…</option>
        <option value="SMALL">Petit</option>
        <option value="MEDIUM">Moyen</option>
        <option value="LARGE">Grand</option>
      </SelectField>

      <SelectField
        id="energyLevel"
        label="Niveau d'énergie"
        error={errors.energyLevel?.message}
        {...register('energyLevel')}
      >
        <option value="">Choisir…</option>
        <option value="LOW">Calme</option>
        <option value="MEDIUM">Modéré</option>
        <option value="HIGH">Élevé</option>
      </SelectField>

      <SelectField
        id="houseTrained"
        label="Propre"
        {...register('houseTrained')}
      >
        <option value="unknown">Je ne sais pas</option>
        <option value="yes">Oui</option>
        <option value="no">Non</option>
      </SelectField>

      <SelectField
        id="goodRecall"
        label="Revient au rappel"
        {...register('goodRecall')}
      >
        <option value="unknown">Je ne sais pas</option>
        <option value="yes">Oui</option>
        <option value="no">Non</option>
      </SelectField>

      <SelectField
        id="walksOnLeash"
        label="Marche en laisse"
        {...register('walksOnLeash')}
      >
        <option value="unknown">Je ne sais pas</option>
        <option value="yes">Oui</option>
        <option value="no">Non</option>
      </SelectField>

      <SelectField
        id="canStayAlone"
        label="Sait rester seul"
        {...register('canStayAlone')}
      >
        <option value="unknown">Je ne sais pas</option>
        <option value="yes">Oui</option>
        <option value="no">Non</option>
      </SelectField>

      <SelectField
        id="dogCategory"
        label="Catégorie"
        error={errors.dogCategory?.message}
        {...register('dogCategory')}
      >
        <option value="">Choisir…</option>
        <option value="NONE">Aucune</option>
        <option value="FIRST">1re catégorie</option>
        <option value="SECOND">2e catégorie</option>
      </SelectField>

      {(category === 'FIRST' || category === 'SECOND') && (
        <p role="status" className="text-sm">
          Chien catégorisé : son détenteur a des obligations légales (permis de
          détention, assurance…).
        </p>
      )}
    </fieldset>
  );
}

export default DogFields;
