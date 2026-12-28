// What GET /api/me/animals returns (the API leaves out empty values)
export type Animal = {
  id: number;
  status: 'AVAILABLE' | 'RESERVED' | 'ADOPTED';
  name: string;
  species: 'CAT' | 'DOG';
  sex: 'MALE' | 'FEMALE';
  birthDate: string;
  birthDateApproximate: boolean;
  breed: string;
  description: string;
  sterilized: boolean;
  vaccinated: boolean;
  identification?: 'CHIP' | 'TATTOO' | null;
  goodWithCats?: boolean | null;
  goodWithDogs?: boolean | null;
  goodWithChildren?: boolean | null;
  specialNeeds?: string | null;
  adoptionFee: number;
  fosterCare?: string | null;
};

// 'unknown' = the shelter could not test
type Answer = 'yes' | 'no' | 'unknown';

// What the form holds: text and checkboxes only
export type AnimalFormValues = {
  name: string;
  species: string;
  sex: string;
  birthDate: string;
  birthDateApproximate: boolean;
  breed: string;
  description: string;
  sterilized: boolean;
  vaccinated: boolean;
  identification: string;
  goodWithCats: Answer;
  goodWithDogs: Answer;
  goodWithChildren: Answer;
  specialNeeds: string;
  adoptionFee: string;
  fosterCare: string;
};

export const SPECIES_LABELS = { CAT: 'Chat', DOG: 'Chien' };
export const STATUS_LABELS = {
  AVAILABLE: 'Disponible',
  RESERVED: 'Réservé',
  ADOPTED: 'Adopté',
};

function toAnswer(value?: boolean | null): Answer {
  if (value == null) return 'unknown'; // null or absent
  return value ? 'yes' : 'no';
}

function fromAnswer(answer: Answer) {
  return answer === 'unknown' ? null : answer === 'yes';
}

// API -> form. Without an animal: the values of an empty form
export function toFormValues(animal?: Animal): AnimalFormValues {
  return {
    name: animal?.name ?? '',
    species: animal?.species ?? '',
    sex: animal?.sex ?? '',
    birthDate: animal?.birthDate ?? '',
    birthDateApproximate: animal?.birthDateApproximate ?? false,
    breed: animal?.breed ?? '',
    description: animal?.description ?? '',
    sterilized: animal?.sterilized ?? false,
    vaccinated: animal?.vaccinated ?? false,
    identification: animal?.identification ?? '',
    goodWithCats: toAnswer(animal?.goodWithCats),
    goodWithDogs: toAnswer(animal?.goodWithDogs),
    goodWithChildren: toAnswer(animal?.goodWithChildren),
    specialNeeds: animal?.specialNeeds ?? '',
    adoptionFee: animal ? String(animal.adoptionFee) : '',
    fosterCare: animal?.fosterCare ?? '',
  };
}

// Form -> API
export function toPayload(values: AnimalFormValues) {
  return {
    ...values,
    identification: values.identification || null,
    goodWithCats: fromAnswer(values.goodWithCats),
    goodWithDogs: fromAnswer(values.goodWithDogs),
    goodWithChildren: fromAnswer(values.goodWithChildren),
    specialNeeds: values.specialNeeds || null,
    adoptionFee: Number(values.adoptionFee),
    fosterCare: values.fosterCare || null,
  };
}

// "3 ans", "5 mois"...
export function formatAge(birthDate: string) {
  const birth = new Date(birthDate);
  const today = new Date();
  let months =
    (today.getFullYear() - birth.getFullYear()) * 12 +
    today.getMonth() -
    birth.getMonth();
  if (today.getDate() < birth.getDate()) months--;

  if (months < 1) return "moins d'un mois";
  if (months < 24) return `${months} mois`;
  return `${Math.floor(months / 12)} ans`;
}
