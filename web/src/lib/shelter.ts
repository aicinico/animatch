import type { FieldValues, Path, UseFormSetError } from 'react-hook-form';

// GPS point of the chosen address
export type Location = { latitude: number; longitude: number };

// What the user types in the shelter fields
export type ShelterFormValues = {
  name: string;
  legalId: string;
  street: string;
  postalCode: string;
  city: string;
  phone: string;
  description: string;
};

// What GET /api/me/shelter returns (the API leaves out empty values)
export type MyShelter = Omit<ShelterFormValues, 'description'> &
  Location & {
    description?: string | null;
    status: 'PENDING' | 'VALIDATED' | 'REJECTED';
    rejectionReason?: string | null;
  };

// One error returned by the API (HTTP 422)
export type Violation = {
  propertyPath: string;
  message: string;
};

// Shows each API error under its field.
// locationField: where a missing or wrong point is fixed
export function showViolations<T extends FieldValues>(
  violations: Violation[],
  setError: UseFormSetError<T>,
  locationField = 'street',
) {
  for (const { propertyPath, message } of violations) {
    const field = ['latitude', 'longitude'].includes(propertyPath)
      ? locationField
      : propertyPath;
    setError(field as Path<T>, { message });
  }
}
