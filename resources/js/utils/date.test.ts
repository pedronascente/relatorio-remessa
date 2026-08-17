import { describe, expect, it } from 'vitest';
import {
    isValidBrazilianDate,
    isValidCompetence,
    parseBrazilianDateTimeToTimestamp,
    parseCompetenceToNumber,
} from './date';

describe('date validators', () => {
    it('validates competence in MM/YYYY format', () => {
        expect(isValidCompetence('01/2026')).toBe(true);
        expect(isValidCompetence('07/2026')).toBe(true);
        expect(isValidCompetence('12/2027')).toBe(true);
        expect(isValidCompetence('00/2026')).toBe(false);
        expect(isValidCompetence('13/2026')).toBe(false);
        expect(isValidCompetence('07-2026')).toBe(false);
    });

    it('validates real Brazilian dates', () => {
        expect(isValidBrazilianDate('10/08/2026')).toBe(true);
        expect(isValidBrazilianDate('31/02/2026')).toBe(false);
        expect(isValidBrazilianDate('2026-08-10')).toBe(false);
    });

    it('parses sortable date and competence values', () => {
        expect(parseCompetenceToNumber('12/2026')).toBeGreaterThan(parseCompetenceToNumber('01/2026'));
        expect(parseBrazilianDateTimeToTimestamp('01/08/2026 09:00')).toBeGreaterThan(
            parseBrazilianDateTimeToTimestamp('31/07/2026 18:00'),
        );
    });
});
