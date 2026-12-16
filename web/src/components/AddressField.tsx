import { useEffect, useState, type ComponentProps } from 'react';
import TextField from '@/components/TextField';
import { searchAddresses, type AddressSuggestion } from '@/lib/geocoding';

type AddressFieldProps = ComponentProps<'input'> & {
  id: string;
  label: string;
  error?: string;
  onSuggestionSelect: (suggestion: AddressSuggestion) => void;
};

// Address input that suggests IGN addresses while typing
function AddressField({
  onSuggestionSelect,
  onChange,
  ...fieldProps
}: AddressFieldProps) {
  const [query, setQuery] = useState('');
  const [suggestions, setSuggestions] = useState<AddressSuggestion[]>([]);

  // Wait for a pause in typing (300 ms) before asking the IGN
  useEffect(() => {
    if (query.trim().length < 3) return;
    let ignore = false; // an older answer must not replace a newer one
    const timer = setTimeout(async () => {
      const results = await searchAddresses(query);
      if (!ignore) setSuggestions(results);
    }, 300);
    return () => {
      ignore = true;
      clearTimeout(timer);
    };
  }, [query]);

  function select(suggestion: AddressSuggestion) {
    onSuggestionSelect(suggestion);
    setSuggestions([]); // close the list
  }

  return (
    <div className="relative">
      <TextField
        autoComplete="off"
        placeholder="Commencez à taper, puis choisissez dans la liste"
        {...fieldProps}
        onChange={(event) => {
          onChange?.(event); // keep React Hook Form informed
          setQuery(event.target.value);
          if (event.target.value.trim().length < 3) setSuggestions([]);
        }}
      />
      {suggestions.length > 0 && (
        <ul className="absolute z-10 mt-1 w-full rounded-lg border bg-background shadow">
          {suggestions.map((suggestion) => (
            <li key={suggestion.label}>
              <button
                type="button"
                className="w-full px-2.5 py-2 text-left text-sm hover:bg-muted"
                onClick={() => select(suggestion)}
              >
                {suggestion.label}
              </button>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

export default AddressField;
