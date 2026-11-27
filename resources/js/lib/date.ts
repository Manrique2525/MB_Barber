import { format } from 'date-fns';
import type { Locale } from 'date-fns/locale';

const CALENDAR_DATE_PATTERN = /^(\d{4})-(\d{2})-(\d{2})$/;

export function parseCalendarDate(value: string | null | undefined): Date | undefined {
    if (!value) return undefined;

    const match = CALENDAR_DATE_PATTERN.exec(value);
    if (!match) return undefined;

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    const date = new Date(year, month - 1, day);

    if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
        return undefined;
    }

    return date;
}

export function formatCalendarDate(date: Date): string {
    const year = String(date.getFullYear()).padStart(4, '0');
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
}

export function formatDisplayDate(date: Date, pattern = 'dd/MM/yyyy', locale?: Locale): string {
    return locale ? format(date, pattern, { locale }) : format(date, pattern);
}

export function todayCalendarDateInTimeZone(timeZone?: string | null): string {
    const now = new Date();

    if (timeZone) {
        try {
            const parts = new Intl.DateTimeFormat('en-US', {
                timeZone,
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
            }).formatToParts(now);

            const year = parts.find((part) => part.type === 'year')?.value;
            const month = parts.find((part) => part.type === 'month')?.value;
            const day = parts.find((part) => part.type === 'day')?.value;

            if (year && month && day) {
                return `${year}-${month}-${day}`;
            }
        } catch {
            return formatCalendarDate(new Date(now.getFullYear(), now.getMonth(), now.getDate()));
        }
    }

    return formatCalendarDate(new Date(now.getFullYear(), now.getMonth(), now.getDate()));
}
