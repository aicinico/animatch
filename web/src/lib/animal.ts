// The files are WebP pictures: thumb = 300 px, card = 1080 px
export type AnimalPhoto = {
  id: number;
  thumbUrl: string;
  cardUrl: string;
};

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
  // Dogs only
  size?: 'SMALL' | 'MEDIUM' | 'LARGE' | null;
  energyLevel?: 'LOW' | 'MEDIUM' | 'HIGH' | null;
  houseTrained?: boolean | null;
  goodRecall?: boolean | null;
  walksOnLeash?: boolean | null;
  canStayAlone?: boolean | null;
  dogCategory?: 'NONE' | 'FIRST' | 'SECOND' | null;
  // Screening criteria (maxAbsence: dogs only)
  requiredOutdoor: 'NONE' | 'BALCONY' | 'GARDEN';
  requiredHousing?: 'APARTMENT' | 'HOUSE' | null;
  rejectChildren: boolean;
  rejectCats: boolean;
  rejectDogs: boolean;
  maxAbsence?:
    'UNDER_4H' | 'FROM_4H_TO_6H' | 'FROM_6H_TO_8H' | 'OVER_8H' | null;
  // The first one is the main photo
  photos: AnimalPhoto[];
};

// What GET /api/me/discovery returns: only what an adopter may see
export type DiscoveredAnimal = Pick<
  Animal,
  | 'id'
  | 'name'
  | 'species'
  | 'sex'
  | 'birthDate'
  | 'birthDateApproximate'
  | 'breed'
  | 'description'
  | 'photos'
> & {
  shelterName: string;
  city: string;
  distance: number; // in kilometres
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
  size: string;
  energyLevel: string;
  houseTrained: Answer;
  goodRecall: Answer;
  walksOnLeash: Answer;
  canStayAlone: Answer;
  dogCategory: string;
  requiredOutdoor: string;
  requiredHousing: string;
  rejectChildren: boolean;
  rejectCats: boolean;
  rejectDogs: boolean;
  maxAbsence: string;
};

export const SPECIES_LABELS = { CAT: 'Chat', DOG: 'Chien' };
export const SEX_LABELS = { MALE: 'Mâle', FEMALE: 'Femelle' };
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
    size: animal?.size ?? '',
    energyLevel: animal?.energyLevel ?? '',
    houseTrained: toAnswer(animal?.houseTrained),
    goodRecall: toAnswer(animal?.goodRecall),
    walksOnLeash: toAnswer(animal?.walksOnLeash),
    canStayAlone: toAnswer(animal?.canStayAlone),
    dogCategory: animal?.dogCategory ?? '',
    requiredOutdoor: animal?.requiredOutdoor ?? 'NONE',
    requiredHousing: animal?.requiredHousing ?? '',
    rejectChildren: animal?.rejectChildren ?? false,
    rejectCats: animal?.rejectCats ?? false,
    rejectDogs: animal?.rejectDogs ?? false,
    maxAbsence: animal?.maxAbsence ?? '',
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
    // For a cat, the API clears these fields
    size: values.size || null,
    energyLevel: values.energyLevel || null,
    houseTrained: fromAnswer(values.houseTrained),
    goodRecall: fromAnswer(values.goodRecall),
    walksOnLeash: fromAnswer(values.walksOnLeash),
    canStayAlone: fromAnswer(values.canStayAlone),
    dogCategory: values.dogCategory || null,
    maxAbsence: values.maxAbsence || null,
    // For both species
    requiredHousing: values.requiredHousing || null,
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
