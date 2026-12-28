import type { ComponentProps } from 'react';
import { Label } from '@/components/ui/label';

// Label + drop-down list + error message, for one form field
type SelectFieldProps = ComponentProps<'select'> & {
  id: string;
  label: string;
  error?: string;
};

function SelectField({ id, label, error, ...selectProps }: SelectFieldProps) {
  return (
    <div className="flex flex-col gap-2">
      <Label htmlFor={id}>{label}</Label>
      <select
        id={id}
        className="h-8 rounded-lg border border-input bg-transparent px-2.5 aria-invalid:border-destructive aria-invalid:ring-3 aria-invalid:ring-destructive/20"
        aria-invalid={error ? true : undefined}
        aria-describedby={`${id}-error`}
        {...selectProps}
      />
      {error && (
        <p id={`${id}-error`} className="text-sm text-destructive">
          {error}
        </p>
      )}
    </div>
  );
}

export default SelectField;
