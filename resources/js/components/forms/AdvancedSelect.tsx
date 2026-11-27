import { useEffect, useId, useMemo, useRef, useState } from 'react';
import Select, { components as reactSelectComponents } from 'react-select';
import type {
    ClassNamesConfig,
    ClearIndicatorProps,
    DropdownIndicatorProps,
    InputProps,
    LoadingIndicatorProps,
    StylesConfig,
} from 'react-select';

export interface AdvancedSelectOption<TValue extends string | number = string> {
    value: TValue;
    label: string;
    description?: string;
    disabled?: boolean;
}

interface AdvancedSelectBaseProps<TValue extends string | number> {
    options: readonly AdvancedSelectOption<TValue>[];
    loadOptions?: (
        inputValue: string,
        signal: AbortSignal,
    ) => Promise<readonly AdvancedSelectOption<TValue>[]>;
    placeholder?: string;
    isClearable?: boolean;
    isDisabled?: boolean;
    isLoading?: boolean;
    isSearchable?: boolean;
    label?: string;
    name?: string;
    required?: boolean;
    error?: string;
    hint?: string;
    noResultsMessage?: string;
    loadingMessage?: string;
    searchErrorMessage?: string;
    debounceMs?: number;
}

interface AdvancedSingleSelectProps<
    TValue extends string | number,
> extends AdvancedSelectBaseProps<TValue> {
    isMulti?: false;
    value?: TValue | null;
    defaultValue?: TValue | null;
    onChange?: (value: TValue | null) => void;
}

interface AdvancedMultiSelectProps<
    TValue extends string | number,
> extends AdvancedSelectBaseProps<TValue> {
    isMulti: true;
    value?: TValue[];
    defaultValue?: TValue[];
    onChange?: (value: TValue[]) => void;
}

export type AdvancedSelectProps<TValue extends string | number = string> =
    AdvancedSingleSelectProps<TValue> | AdvancedMultiSelectProps<TValue>;

type SelectOption<TValue extends string | number> = AdvancedSelectOption<TValue>;

function AccessibleClearIndicator<TValue extends string | number>({
    clearValue,
    innerProps,
}: ClearIndicatorProps<SelectOption<TValue>, boolean>) {
    return (
        <div
            {...innerProps}
            aria-hidden={undefined}
            aria-label="Limpiar selección"
            role="button"
            tabIndex={0}
            onKeyDown={(event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    clearValue();
                }
            }}
            className="flex cursor-pointer items-center rounded-lg p-0.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:text-gray-500 dark:hover:bg-white/5 dark:hover:text-gray-300"
        >
            <svg aria-hidden="true" viewBox="0 0 20 20" fill="none" className="h-4 w-4">
                <path
                    d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.03a1.2 1.2 0 0 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697L11.587 10l2.761 3.152a1.2 1.2 0 0 1 0 1.697z"
                    stroke="currentColor"
                    strokeWidth="1.6"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
            </svg>
        </div>
    );
}

function TailDropdownIndicator<TValue extends string | number>({
    innerProps,
    isDisabled,
}: DropdownIndicatorProps<SelectOption<TValue>, boolean>) {
    return (
        <div
            {...innerProps}
            aria-hidden="true"
            className={`flex items-center px-2 text-gray-400 transition dark:text-gray-500 ${
                isDisabled
                    ? 'cursor-not-allowed opacity-60'
                    : 'hover:text-gray-600 dark:hover:text-gray-300'
            }`}
        >
            <svg viewBox="0 0 20 20" fill="none" className="size-4">
                <path
                    d="m6 8 4 4 4-4"
                    stroke="currentColor"
                    strokeWidth="1.6"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                />
            </svg>
        </div>
    );
}

function TailLoadingIndicator<TValue extends string | number>({
    innerProps,
}: LoadingIndicatorProps<SelectOption<TValue>, boolean>) {
    return (
        <div {...innerProps} aria-hidden="true" className="flex items-center px-2">
            <span className="size-4 animate-spin rounded-full border-2 border-brand-100 border-t-brand-500 dark:border-brand-950 dark:border-t-brand-400" />
        </div>
    );
}

function AdvancedSelectImplementation<TValue extends string | number>(
    props: AdvancedSelectProps<TValue>,
) {
    const {
        options,
        loadOptions,
        placeholder = 'Seleccionar...',
        isClearable = true,
        isDisabled = false,
        isLoading = false,
        isSearchable = true,
        label,
        name,
        required = false,
        error,
        hint,
        noResultsMessage = 'Sin resultados',
        loadingMessage = 'Cargando opciones...',
        searchErrorMessage = 'No se pudieron cargar las opciones. Intenta de nuevo.',
        debounceMs = 300,
    } = props;

    const generatedId = useId();
    const inputId = `${generatedId}-input`;
    const isMulti = props.isMulti === true;
    const [inputValue, setInputValue] = useState('');
    const [remoteOptions, setRemoteOptions] = useState<readonly SelectOption<TValue>[]>([]);
    const [remoteLoading, setRemoteLoading] = useState(false);
    const [remoteError, setRemoteError] = useState(false);
    const requestRef = useRef(0);
    const describedBy =
        [
            error ? `${generatedId}-error` : null,
            hint ? `${generatedId}-hint` : null,
            remoteError ? `${generatedId}-remote-error` : null,
        ]
            .filter(Boolean)
            .join(' ') || undefined;

    useEffect(() => {
        if (!loadOptions || isDisabled) return;

        const controller = new AbortController();
        const requestId = ++requestRef.current;

        if (inputValue.length === 0) {
            setRemoteOptions([]);
            setRemoteLoading(false);
            setRemoteError(false);
            return () => {
                requestRef.current += 1;
                controller.abort();
            };
        }

        setRemoteLoading(true);
        setRemoteError(false);
        const timeout = window.setTimeout(() => {
            void loadOptions(inputValue, controller.signal)
                .then((loaded) => {
                    if (requestId === requestRef.current && !controller.signal.aborted) {
                        setRemoteOptions(loaded);
                        setRemoteError(false);
                    }
                })
                .catch(() => {
                    if (requestId === requestRef.current && !controller.signal.aborted) {
                        setRemoteOptions([]);
                        setRemoteError(true);
                    }
                })
                .finally(() => {
                    if (requestId === requestRef.current && !controller.signal.aborted) {
                        setRemoteLoading(false);
                    }
                });
        }, debounceMs);

        return () => {
            requestRef.current += 1;
            window.clearTimeout(timeout);
            controller.abort();
        };
    }, [debounceMs, inputValue, isDisabled, loadOptions]);

    const selectedValues = useMemo<TValue[]>(() => {
        if (props.isMulti) {
            return props.value ?? props.defaultValue ?? [];
        }

        const value = props.value ?? props.defaultValue ?? null;
        return value === null || value === '' ? [] : [value as TValue];
    }, [props.defaultValue, props.isMulti, props.value]);

    const allOptions = useMemo<SelectOption<TValue>[]>(() => {
        const byValue = new Map<string, SelectOption<TValue>>();
        [...options, ...remoteOptions].forEach((option) => {
            byValue.set(String(option.value), option);
        });
        selectedValues.forEach((value) => {
            const key = String(value);
            if (!byValue.has(key)) {
                byValue.set(key, { value, label: String(value) });
            }
        });
        return Array.from(byValue.values());
    }, [options, remoteOptions, selectedValues]);

    const selectedOptions = useMemo<SelectOption<TValue>[]>(() => {
        const byValue = new Map(allOptions.map((option) => [String(option.value), option]));
        return selectedValues
            .map((value) => byValue.get(String(value)))
            .filter((option): option is SelectOption<TValue> => option !== undefined);
    }, [allOptions, selectedValues]);

    const styles = useMemo<StylesConfig<SelectOption<TValue>, boolean>>(
        () => ({
            control: (base, state) => ({
                ...base,
                minHeight: 40,
                borderRadius: 10,
                borderColor: undefined,
                backgroundColor: undefined,
                boxShadow: undefined,
                color: undefined,
                fontSize: '0.875rem',
                cursor: state.isDisabled ? 'not-allowed' : 'default',
                opacity: state.isDisabled ? 0.65 : 1,
                ':hover': {},
            }),
            input: (base) => ({ ...base, color: undefined, fontSize: '0.875rem' }),
            singleValue: (base) => ({ ...base, color: undefined, fontSize: '0.875rem' }),
            placeholder: (base) => ({ ...base, color: undefined, fontSize: '0.875rem' }),
            dropdownIndicator: (base) => ({ ...base, color: undefined, padding: 8 }),
            clearIndicator: (base) => ({ ...base, color: undefined, padding: 4 }),
            indicatorSeparator: (base) => ({ ...base, backgroundColor: undefined }),
            menu: (base) => ({
                ...base,
                zIndex: 1080,
                marginTop: 6,
                borderRadius: 12,
                border: undefined,
                backgroundColor: undefined,
                overflow: 'hidden',
                boxShadow: undefined,
                fontSize: '0.875rem',
            }),
            menuList: (base) => ({ ...base, padding: 4 }),
            menuPortal: (base) => ({ ...base, zIndex: 1080 }),
            option: (base, state) => ({
                ...base,
                borderRadius: 8,
                padding: '8px 10px',
                fontSize: '0.875rem',
                color: undefined,
                backgroundColor: undefined,
                cursor: state.isDisabled ? 'not-allowed' : 'pointer',
            }),
            multiValue: (base) => ({ ...base, borderRadius: 6, backgroundColor: undefined }),
            multiValueLabel: (base) => ({ ...base, color: undefined, fontSize: '0.8125rem' }),
            multiValueRemove: (base) => ({
                ...base,
                color: undefined,
                borderRadius: 6,
                ':hover': {},
            }),
            noOptionsMessage: (base) => ({ ...base, color: undefined, fontSize: '0.875rem' }),
            loadingMessage: (base) => ({ ...base, color: undefined, fontSize: '0.875rem' }),
        }),
        [],
    );

    const classNames = useMemo<ClassNamesConfig<SelectOption<TValue>, boolean>>(
        () => ({
            control: (state) =>
                [
                    'flex min-h-10 rounded-[10px] border bg-white text-sm shadow-theme-xs transition focus-within:ring-3 focus-within:ring-brand-500/20 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[var(--color-focus-ring)] dark:bg-gray-900',
                    error || remoteError
                        ? 'border-red-500! text-gray-800 hover:border-red-500 focus-within:border-red-500 dark:border-red-400! dark:text-gray-200 dark:focus-within:border-red-400'
                        : 'border-gray-300 text-gray-700 hover:border-brand-300 focus-within:border-brand-300 dark:border-gray-700 dark:text-gray-300 dark:hover:border-brand-800 dark:focus-within:border-brand-800',
                    state.isDisabled ? 'cursor-not-allowed opacity-60' : '',
                ]
                    .filter(Boolean)
                    .join(' '),
            input: () => 'text-sm text-gray-800 dark:text-gray-200',
            singleValue: () => 'text-sm text-gray-800 dark:text-gray-200',
            placeholder: () => 'text-sm text-gray-400 dark:text-gray-500',
            dropdownIndicator: () =>
                'p-2 text-gray-400 transition hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300',
            clearIndicator: () =>
                'p-1 text-gray-400 transition hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300',
            indicatorSeparator: () => 'bg-gray-200 dark:bg-gray-700',
            menu: () =>
                'mt-1.5 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-theme-lg dark:border-gray-800 dark:bg-gray-800',
            menuList: () => 'p-1',
            option: (state) =>
                [
                    'rounded-lg px-2.5 py-2 text-sm text-gray-700 dark:text-gray-300',
                    state.isSelected
                        ? 'bg-brand-50! text-brand-600! dark:bg-brand-500/15! dark:text-brand-400!'
                        : '',
                    state.isFocused && !state.isSelected ? 'bg-gray-100 dark:bg-white/5' : '',
                    state.isDisabled
                        ? 'cursor-not-allowed text-gray-300 dark:text-gray-600'
                        : 'cursor-pointer',
                ]
                    .filter(Boolean)
                    .join(' '),
            multiValue: () =>
                'rounded-md bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
            multiValueLabel: () => 'px-1.5 py-0.5 text-xs text-brand-600 dark:text-brand-400',
            multiValueRemove: () =>
                'rounded-r-md px-1 text-brand-500 transition hover:bg-brand-100 hover:text-brand-700 dark:hover:bg-brand-500/25 dark:hover:text-brand-300',
            noOptionsMessage: () => 'px-3 py-2 text-sm text-gray-500 dark:text-gray-400',
            loadingMessage: () => 'px-3 py-2 text-sm text-gray-500 dark:text-gray-400',
        }),
        [error, remoteError],
    );

    const inputComponent = useMemo(
        () =>
            function DescribedInput(inputProps: InputProps<SelectOption<TValue>, boolean>) {
                return (
                    <reactSelectComponents.Input
                        {...inputProps}
                        aria-describedby={
                            [inputProps['aria-describedby'], describedBy]
                                .filter(Boolean)
                                .join(' ') || undefined
                        }
                        aria-required={required || undefined}
                    />
                );
            },
        [describedBy, required],
    );

    const handleChange = (next: SelectOption<TValue> | readonly SelectOption<TValue>[] | null) => {
        if (props.isMulti) {
            const values = Array.isArray(next) ? next.map((option) => option.value) : [];
            (props.onChange as ((value: TValue[]) => void) | undefined)?.(values);
            return;
        }

        const value =
            next !== null && !Array.isArray(next) ? (next as SelectOption<TValue>).value : null;
        (props.onChange as ((value: TValue | null) => void) | undefined)?.(value);
    };

    const select = (
        <Select<SelectOption<TValue>, boolean>
            inputId={inputId}
            instanceId={generatedId}
            aria-invalid={Boolean(error || remoteError)}
            aria-required={required || undefined}
            aria-busy={isLoading || remoteLoading}
            aria-describedby={describedBy}
            getOptionLabel={(option) => option.label}
            isOptionDisabled={(option) => Boolean(option.disabled)}
            components={{
                ClearIndicator: AccessibleClearIndicator<TValue>,
                DropdownIndicator: TailDropdownIndicator<TValue>,
                LoadingIndicator: TailLoadingIndicator<TValue>,
                Input: inputComponent,
            }}
            options={allOptions}
            value={isMulti ? selectedOptions : (selectedOptions[0] ?? null)}
            onChange={handleChange}
            onInputChange={setInputValue}
            placeholder={placeholder}
            isClearable={isClearable}
            isDisabled={isDisabled}
            isLoading={isLoading || remoteLoading}
            isSearchable={isSearchable}
            isMulti={isMulti}
            closeMenuOnSelect={!isMulti}
            menuPlacement="auto"
            menuPosition="fixed"
            menuPortalTarget={typeof document === 'undefined' ? undefined : document.body}
            noOptionsMessage={() => noResultsMessage}
            loadingMessage={() => loadingMessage}
            styles={styles}
            classNames={classNames}
            formatOptionLabel={(option) => (
                <span className="flex flex-col">
                    <span className="text-sm leading-5 font-medium">{option.label}</span>
                    {option.description && (
                        <span className="mt-0.5 text-xs leading-4 text-gray-500 dark:text-gray-400">
                            {option.description}
                        </span>
                    )}
                </span>
            )}
        />
    );

    return (
        <div className="w-full">
            {label && (
                <label htmlFor={inputId} className="label">
                    {label}
                    {required && (
                        <>
                            <span aria-hidden="true"> *</span>
                            <span className="sr-only"> (obligatorio)</span>
                        </>
                    )}
                </label>
            )}

            {select}

            {remoteError && !error && (
                <p
                    id={`${generatedId}-remote-error`}
                    className="mt-2 text-sm leading-5 font-normal text-red-600 dark:text-red-400"
                    role="alert"
                >
                    {searchErrorMessage}
                </p>
            )}

            {name &&
                (isMulti ? (
                    selectedValues.map((value) => (
                        <input
                            key={String(value)}
                            type="hidden"
                            name={`${name}[]`}
                            value={String(value)}
                        />
                    ))
                ) : (
                    <input
                        type="hidden"
                        name={name}
                        value={selectedValues[0] === undefined ? '' : String(selectedValues[0])}
                    />
                ))}

            {hint && !error && (
                <p
                    id={`${generatedId}-hint`}
                    className="mt-2 text-sm leading-5 text-gray-500 dark:text-gray-400"
                >
                    {hint}
                </p>
            )}

            {error && (
                <p
                    id={`${generatedId}-error`}
                    className="mt-2 text-sm leading-5 font-normal text-red-600 dark:text-red-400"
                    role="alert"
                >
                    {error}
                </p>
            )}
        </div>
    );
}

export default function AdvancedSelect<TValue extends string | number = string>(
    props: AdvancedSelectProps<TValue>,
) {
    return <AdvancedSelectImplementation {...props} />;
}
