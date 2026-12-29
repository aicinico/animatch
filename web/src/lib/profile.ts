// What GET /api/me/profile returns (the API leaves out empty values)
export type Profile = {
  firstName: string;
  adult: boolean;
  lookingFor: 'CAT' | 'DOG' | 'BOTH';
  housing: 'APARTMENT' | 'HOUSE';
  outdoor: 'NONE' | 'BALCONY' | 'GARDEN';
  hasChildren: boolean;
  pets: ('CAT' | 'DOG' | 'OTHER')[];
  dailyAbsence?: 'UNDER_4H' | 'FROM_4H_TO_6H' | 'FROM_6H_TO_8H' | 'OVER_8H';
};

// What the form holds. An empty text = not answered yet
export type ProfileFormValues = {
  firstName: string;
  adult: boolean;
  lookingFor: string;
  housing: string;
  outdoor: string;
  hasChildren: '' | 'yes' | 'no';
  pets: string[]; // the checked boxes, "NONE" included
  dailyAbsence: string;
};

export const EMPTY_PROFILE: ProfileFormValues = {
  firstName: '',
  adult: false,
  lookingFor: '',
  housing: '',
  outdoor: '',
  hasChildren: '',
  pets: [],
  dailyAbsence: '',
};

// API -> form
export function toFormValues(profile: Profile): ProfileFormValues {
  return {
    firstName: profile.firstName,
    adult: profile.adult,
    lookingFor: profile.lookingFor,
    housing: profile.housing,
    outdoor: profile.outdoor,
    hasChildren: profile.hasChildren ? 'yes' : 'no',
    pets: profile.pets.length > 0 ? profile.pets : ['NONE'],
    dailyAbsence: profile.dailyAbsence ?? '',
  };
}

// Form -> API
export function toPayload(values: ProfileFormValues) {
  return {
    ...values,
    hasChildren: values.hasChildren === 'yes',
    // "None" only exists on screen: the API expects an empty list
    pets: values.pets.filter((pet) => pet !== 'NONE'),
    // Only asked to those looking for a dog
    dailyAbsence: values.lookingFor === 'CAT' ? null : values.dailyAbsence,
  };
}
