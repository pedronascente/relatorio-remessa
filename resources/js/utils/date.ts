export function isValidCompetence(value: string): boolean {
    if (!/^(0[1-9]|1[0-2])\/\d{4}$/.test(value)) {
        return false;
    }

    return Number(value.slice(3)) >= 2000;
}

export function isValidBrazilianDate(value: string): boolean {
    if (!/^\d{2}\/\d{2}\/\d{4}$/.test(value)) {
        return false;
    }

    const [day, month, year] = value.split('/').map(Number);
    const date = new Date(year, month - 1, day);

    return date.getFullYear() === year && date.getMonth() === month - 1 && date.getDate() === day;
}

export function parseBrazilianDateToTimestamp(value: string): number {
    if (!isValidBrazilianDate(value)) {
        return Number.NEGATIVE_INFINITY;
    }

    const [day, month, year] = value.split('/').map(Number);
    return new Date(year, month - 1, day).getTime();
}

export function parseBrazilianDateTimeToTimestamp(value: string): number {
    const match = value.match(/^(\d{2})\/(\d{2})\/(\d{4})\s+(\d{2}):(\d{2})$/);

    if (!match) {
        return Number.NEGATIVE_INFINITY;
    }

    const [, day, month, year, hour, minute] = match.map(Number);
    const date = new Date(year, month - 1, day, hour, minute);

    if (
        date.getFullYear() !== year
        || date.getMonth() !== month - 1
        || date.getDate() !== day
        || date.getHours() !== hour
        || date.getMinutes() !== minute
    ) {
        return Number.NEGATIVE_INFINITY;
    }

    return date.getTime();
}

export function parseCompetenceToNumber(value: string): number {
    if (!isValidCompetence(value)) {
        return Number.NEGATIVE_INFINITY;
    }

    const [month, year] = value.split('/').map(Number);
    return year * 100 + month;
}

export function dateInputToBrazilian(value: string): string {
    if (!value) {
        return '';
    }

    const [year, month, day] = value.split('-');
    return `${day}/${month}/${year}`;
}

export function brazilianToDateInput(value: string): string {
    if (!isValidBrazilianDate(value)) {
        return '';
    }

    const [day, month, year] = value.split('/');
    return `${year}-${month}-${day}`;
}

export function brazilianToIsoDate(value: string): string {
    return brazilianToDateInput(value);
}

export function isoDateToBrazilian(value: string | null): string {
    if (!value) {
        return '';
    }

    const [date] = value.split('T');
    const [year, month, day] = date.split('-');

    if (!year || !month || !day) {
        return value;
    }

    return `${day}/${month}/${year}`;
}

export function isoDateTimeToBrazilian(value: string | null): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(date);
}

export function nowBrazilian(): string {
    return new Intl.DateTimeFormat('pt-BR', {
        dateStyle: 'short',
        timeStyle: 'short',
    }).format(new Date());
}
