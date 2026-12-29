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
  // Absent from the profiles saved before the location existed
  city?: string;
  latitude?: number;
  longitude?: number;
  searchRadius: number; // in kilometres
  experience?: string;
  introduction?: string;
  // Computed or changed apart: not in the form
  photo?: { thumbUrl: string; cardUrl: string } | null;
  completeness: number; // percentage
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
  city: string;
  latitude: number | null; // null = no place chosen
  longitude: number | null;
  searchRadius: string;
  experience: string;
  introduction: string;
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
  city: '',
  latitude: null,
  longitude: null,
  searchRadius: '50',
  experience: '',
  introduction: '',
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
    city: profile.city ?? '',
    latitude: profile.latitude ?? null,
    longitude: profile.longitude ?? null,
    searchRadius: String(profile.searchRadius),
    experience: profile.experience ?? '',
    introduction: profile.introduction ?? '',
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
    searchRadius: Number(values.searchRadius),
    experience: values.experience.trim() || null,
    introduction: values.introduction.trim() || null,
  };
}
