import 'react-day-picker/style.css';
import { es } from 'react-day-picker/locale/es';
import type { ClassNames, DateRange, Matcher } from 'react-day-picker';
import { DayPicker } from 'react-day-picker';
import { useEffect, useId, useMemo, useRef, useState } from 'react';
import { createPortal } from 'react-dom';
import { formatCalendarDate, formatDisplayDate, parseCalendarDate } from '@/lib/date';

const esMX = { ...es, code: 'es-MX' };
const EMPTY_RANGE: DateRangeValue = { from: null, to: null };

export interface DateRangeValue {
    from: string | null;
    to: string | null;
}

interface DatePickerBaseProps {
    label?: string;
    error?: string;
    hint?: string;
    placeholder?: string;
    disabled?: boolean;
    loading?: boolean;
    minDate?: string;
    maxDate?: string;
    disabledDates?: readonly string[];
    displayFormat?: string;
    name?: string;
    nameFrom?: string;
    nameTo?: string;
}

interface SingleDatePickerProps extends DatePickerBaseProps {
    mode?: 'single';
    value?: string | null;
    defaultValue?: string | null;
    onChange?: (value: string | null) => void;
}

interface RangeDatePickerProps extends DatePickerBaseProps {
    mode: 'range';
    value?: DateRangeValue | null;
    defaultValue?: DateRangeValue | null;
    onChange?: (value: DateRangeValue) => void;
}

export type DatePickerProps = SingleDatePickerProps | RangeDatePickerProps;

const calendarClassNames: Partial<ClassNames> = {
    root: 'w-full text-sm',
    months: 'flex flex-col gap-3',
    month: 'space-y-2',
    month_caption: 'flex h-9 items-center justify-between gap-2',
    caption_label: 'text-sm leading-5 font-medium text-gray-800 dark:text-white/90',
    dropdowns: 'flex items-center gap-1.5',
    dropdown:
        'rounded-lg border border-gray-300 bg-white px-2 py-1 text-xs font-normal text-gray-700 shadow-theme-xs dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300',
    nav: 'flex items-center gap-1',
    button_previous:
        'inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-brand-400',
    button_next:
        'inline-flex size-8 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-700 shadow-theme-xs transition hover:bg-gray-50 hover:text-brand-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-brand-400',
    chevron: 'size-3.5',
    month_grid: 'w-full table-fixed border-collapse',
    weekdays: '',
    weekday: 'size-8 text-xs font-medium text-gray-500 uppercase dark:text-gray-400',
    week: '',
    day: 'size-8 p-0 text-center text-sm',
    day_button:
        'mx-auto flex size-8 items-center justify-center rounded-lg text-gray-700 transition hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-white/5',
    selected:
        '[&>button]:bg-brand-50! [&>button]:text-brand-600! dark:[&>button]:bg-brand-500/15! dark:[&>button]:text-brand-400!',
    today: '[&>button]:ring-1 [&>button]:ring-brand-300 dark:[&>button]:ring-brand-500/50',
    disabled:
        '[&>button]:cursor-not-allowed [&>button]:text-gray-300! [&>button]:hover:bg-transparent dark:[&>button]:text-gray-600!',
    outside: '[&>button]:text-gray-400/60',
    hidden: 'invisible',
    range_start:
        '[&>button]:bg-brand-50! [&>button]:text-brand-600! dark:[&>button]:bg-brand-500/15! dark:[&>button]:text-brand-400!',
    range_end:
        '[&>button]:bg-brand-50! [&>button]:text-brand-600! dark:[&>button]:bg-brand-500/15! dark:[&>button]:text-brand-400!',
    range_middle:
        '[&>button]:bg-brand-50! [&>button]:text-brand-600! dark:[&>button]:bg-brand-500/15! dark:[&>button]:text-brand-400!',
};

export default function DatePicker(props: DatePickerProps) {
    const {
        label,
        error,
        hint,
        placeholder = 'Seleccionar fecha',
        disabled = false,
        loading = false,
        minDate,
        maxDate,
        disabledDates,
        displayFormat = 'dd/MM/yyyy',
        name,
        nameFrom,
        nameTo,
    } = props;

    const generatedId = useId();
    const triggerId = `${generatedId}-trigger`;
    const popoverId = `${generatedId}-popover`;
    const describedBy = error ? `${generatedId}-error` : hint ? `${generatedId}-hint` : undefined;
    const isRange = props.mode === 'range';
    const isDisabled = disabled || loading;

    const [internalSingle, setInternalSingle] = useState<string | null>(() =>
        props.mode === 'range' ? null : (props.value ?? props.defaultValue ?? null),
    );
    const [internalRange, setInternalRange] = useState<DateRangeValue>(() =>
        props.mode === 'range'
            ? (props.value ?? props.defaultValue ?? { from: null, to: null })
            : { from: null, to: null },
    );

    const [open, setOpen] = useState(false);
    const [position, setPosition] = useState({ top: 0, left: 0, width: 340 });
    const triggerRef = useRef<HTMLButtonElement>(null);
    const popoverRef = useRef<HTMLDivElement>(null);

    const singleValue =
        props.mode === 'range' ? null : props.value !== undefined ? props.value : internalSingle;
    const rangeValue =
        props.mode === 'range'
            ? props.value !== undefined
                ? (props.value ?? EMPTY_RANGE)
                : internalRange
            : internalRange;

    const minDateObject = useMemo(() => parseCalendarDate(minDate), [minDate]);
    const maxDateObject = useMemo(() => parseCalendarDate(maxDate), [maxDate]);

    const disabledMatchers = useMemo<Matcher[]>(() => {
        const matchers: Matcher[] = [];
        if (minDateObject) matchers.push({ before: minDateObject });
        if (maxDateObject) matchers.push({ after: maxDateObject });
        disabledDates?.forEach((value) => {
            const date = parseCalendarDate(value);
            if (date) matchers.push(date);
        });
        return matchers;
    }, [disabledDates, maxDateObject, minDateObject]);

    const selectedSingleDate = useMemo(() => parseCalendarDate(singleValue), [singleValue]);
    const selectedRange = useMemo<DateRange | undefined>(() => {
        if (!isRange) return undefined;
        const from = parseCalendarDate(rangeValue.from);
        const to = parseCalendarDate(rangeValue.to);
        return from || to ? { from, to } : undefined;
    }, [isRange, rangeValue.from, rangeValue.to]);

    const defaultMonth = useMemo(
        () => selectedSingleDate ?? selectedRange?.from ?? minDateObject ?? new Date(),
        [minDateObject, selectedRange?.from, selectedSingleDate],
    );

    const displayText = useMemo(() => {
        if (isRange) {
            const from = parseCalendarDate(rangeValue.from);
            const to = parseCalendarDate(rangeValue.to);
            if (from && to) {
                return `${formatDisplayDate(from, displayFormat, esMX)} — ${formatDisplayDate(to, displayFormat, esMX)}`;
            }
            if (from) return `Desde ${formatDisplayDate(from, displayFormat, esMX)}`;
            return placeholder;
        }

        const date = parseCalendarDate(singleValue);
        return date ? formatDisplayDate(date, displayFormat, esMX) : placeholder;
    }, [displayFormat, isRange, placeholder, rangeValue.from, rangeValue.to, singleValue]);

    useEffect(() => {
        if (!open) return;

        const updatePosition = () => {
            const rect = triggerRef.current?.getBoundingClientRect();
            if (!rect) return;

            const width = Math.min(340, window.innerWidth - 24);
            const left = Math.max(12, Math.min(rect.left, window.innerWidth - width - 12));
            const estimatedHeight = 380;
            const below = rect.bottom + 8;
            const top =
                below + estimatedHeight > window.innerHeight
                    ? Math.max(12, rect.top - estimatedHeight - 8)
                    : below;

            setPosition({ top, left, width });
        };

        updatePosition();
        window.addEventListener('resize', updatePosition);
        window.addEventListener('scroll', updatePosition, true);
        return () => {
            window.removeEventListener('resize', updatePosition);
            window.removeEventListener('scroll', updatePosition, true);
        };
    }, [open]);

    useEffect(() => {
        if (!open) return;

        const handlePointerDown = (event: PointerEvent) => {
            const target = event.target as Node;
            if (triggerRef.current?.contains(target) || popoverRef.current?.contains(target))
                return;
            setOpen(false);
        };

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key !== 'Escape') return;
            setOpen(false);
            triggerRef.current?.focus();
        };

        document.addEventListener('pointerdown', handlePointerDown);
        document.addEventListener('keydown', handleKeyDown);
        return () => {
            document.removeEventListener('pointerdown', handlePointerDown);
            document.removeEventListener('keydown', handleKeyDown);
        };
    }, [open]);

    const commitSingle = (value: string | null) => {
        if (props.mode !== 'range') {
            if (props.value === undefined) setInternalSingle(value);
            props.onChange?.(value);
        }
        setOpen(false);
    };

    const commitRange = (value: DateRangeValue, close: boolean) => {
        if (props.mode === 'range') {
            if (props.value === undefined) setInternalRange(value);
            props.onChange?.(value);
        }
        if (close) setOpen(false);
    };

    const clearValue = () => {
        if (isRange) {
            commitRange({ from: null, to: null }, true);
            return;
        }
        commitSingle(null);
    };

    const calendar = isRange ? (
        <DayPicker
            mode="range"
            locale={esMX}
            weekStartsOn={1}
            captionLayout="dropdown"
            showOutsideDays
            classNames={calendarClassNames}
            selected={selectedRange}
            defaultMonth={defaultMonth}
            startMonth={minDateObject}
            endMonth={maxDateObject}
            disabled={disabledMatchers}
            disableNavigation={isDisabled}
            onSelect={(range) => {
                const from = range?.from ? formatCalendarDate(range.from) : null;
                const to = range?.to ? formatCalendarDate(range.to) : null;
                commitRange({ from, to }, Boolean(from && to && from !== to));
            }}
        />
    ) : (
        <DayPicker
            mode="single"
            locale={esMX}
            weekStartsOn={1}
            captionLayout="dropdown"
            showOutsideDays
            classNames={calendarClassNames}
            selected={selectedSingleDate}
            defaultMonth={defaultMonth}
            startMonth={minDateObject}
            endMonth={maxDateObject}
            disabled={disabledMatchers}
            disableNavigation={isDisabled}
            onSelect={(date) => commitSingle(date ? formatCalendarDate(date) : null)}
        />
    );

    const portalTarget = typeof document === 'undefined' ? null : document.body;

    return (
        <div className="w-full">
            {label && (
                <label id={`${generatedId}-label`} htmlFor={triggerId} className="label">
                    {label}
                </label>
            )}

            <div className="relative">
                <button
                    id={triggerId}
                    ref={triggerRef}
                    type="button"
                    disabled={isDisabled}
                    aria-haspopup="dialog"
                    aria-expanded={open}
                    aria-controls={popoverId}
                    aria-invalid={Boolean(error)}
                    aria-busy={loading}
                    aria-describedby={describedBy}
                    onClick={() => setOpen((current) => !current)}
                    className={`input flex min-h-10 items-center justify-between gap-3 rounded-[10px] border-gray-300 pr-16 text-left text-sm shadow-theme-xs focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 ${
                        error ? 'border-red-500! dark:border-red-400!' : ''
                    }`}
                >
                    <span
                        className={
                            singleValue || rangeValue.from
                                ? 'text-gray-800 dark:text-gray-200'
                                : 'text-gray-400 dark:text-gray-500'
                        }
                    >
                        {displayText}
                    </span>
                    <span
                        aria-hidden="true"
                        className="absolute top-1/2 right-3 -translate-y-1/2 text-gray-400 dark:text-gray-500"
                    >
                        {loading ? (
                            <span className="block size-4 animate-spin rounded-full border-2 border-brand-100 border-t-brand-500 dark:border-brand-950 dark:border-t-brand-400" />
                        ) : (
                            <svg
                                viewBox="0 0 20 20"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.6"
                                strokeLinecap="round"
                                className="size-4"
                            >
                                <rect x="3" y="4.5" width="14" height="12" rx="2" />
                                <path d="M3 8.5h14M7 3v3M13 3v3" />
                            </svg>
                        )}
                    </span>
                </button>

                {(singleValue || rangeValue.from) && !isDisabled && (
                    <button
                        type="button"
                        aria-label="Limpiar fecha"
                        title="Limpiar fecha"
                        onClick={clearValue}
                        className="absolute top-1/2 right-9 flex size-6 -translate-y-1/2 items-center justify-center rounded-md text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 dark:text-gray-500 dark:hover:bg-white/5 dark:hover:text-gray-300"
                    >
                        <svg viewBox="0 0 20 20" fill="none" className="size-3.5">
                            <path
                                d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.03a1.2 1.2 0 0 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697L11.587 10l2.761 3.152a1.2 1.2 0 0 1 0 1.697z"
                                stroke="currentColor"
                                strokeWidth="1.6"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                            />
                        </svg>
                    </button>
                )}
            </div>

            {name && !isRange && <input type="hidden" name={name} value={singleValue ?? ''} />}
            {nameFrom && <input type="hidden" name={nameFrom} value={rangeValue.from ?? ''} />}
            {nameTo && <input type="hidden" name={nameTo} value={rangeValue.to ?? ''} />}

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

            {open &&
                portalTarget &&
                createPortal(
                    <div
                        id={popoverId}
                        ref={popoverRef}
                        role="dialog"
                        aria-label={label ? `Seleccionar ${label}` : 'Seleccionar fecha'}
                        aria-modal="false"
                        style={{
                            position: 'fixed',
                            top: position.top,
                            left: position.left,
                            width: position.width,
                            zIndex: 1080,
                        }}
                        className="rounded-xl border border-gray-200 bg-white p-3 shadow-theme-lg dark:border-gray-800 dark:bg-gray-800"
                    >
                        {calendar}
                        <div className="mt-2 flex items-center justify-between gap-2 border-t border-gray-200 pt-2 dark:border-gray-700">
                            <button
                                type="button"
                                className="btn-secondary h-9! px-3 text-xs"
                                onClick={clearValue}
                            >
                                Limpiar
                            </button>
                            <button
                                type="button"
                                className="btn-primary h-9! px-3 text-xs"
                                onClick={() => setOpen(false)}
                            >
                                Cerrar
                            </button>
                        </div>
                    </div>,
                    portalTarget,
                )}
        </div>
    );
}
