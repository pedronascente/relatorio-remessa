export function maskCompetence(value: string): string {
    const digits = value.replace(/\D/g, '').slice(0, 6);

    if (digits.length <= 2) {
        return digits;
    }

    return `${digits.slice(0, 2)}/${digits.slice(2)}`;
}
