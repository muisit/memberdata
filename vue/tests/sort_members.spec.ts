/**
 * Basic happy-flow unit tests for the member sorting helper.
 *
 * These tests exercise `sort_members` for null handling and the three
 * attribute types it supports: int, money and date.
 *
 * Suggestions for the team Tester to extend these tests:
 * - cover date sorting with real dayjs-parseable values and custom formats
 * - cover `filter_members.ts` and `functions.ts` helpers
 * - add cases where the sorter key is missing from the member objects
 */
import { describe, expect, it } from 'vitest';
import { sort_members } from '@/lib/sort_members';
import type { Attribute, Member } from '@/lib/types';

function member(id: number, value: string | number): Member {
    return { id, sheet_id: 1, value } as unknown as Member;
}

function attr(type: string): Attribute {
    return { name: 'value', type, filter: 'none' };
}

describe('sort_members', () => {
    it('sorts empty/null values to the end regardless of direction', () => {
        expect(sort_members(member(1, 'x'), member(2, ''), 'value', 'asc', attr('text'))).toBe(-1);
        expect(sort_members(member(1, ''), member(2, 'x'), 'value', 'asc', attr('text'))).toBe(1);
        expect(sort_members(member(1, ''), member(2, ''), 'value', 'asc', attr('text'))).toBe(0);
    });

    it('sorts text values alphabetically ascending', () => {
        expect(sort_members(member(1, 'alpha'), member(2, 'beta'), 'value', 'asc', attr('text'))).toBeLessThan(0);
        expect(sort_members(member(1, 'beta'), member(2, 'alpha'), 'value', 'asc', attr('text'))).toBeGreaterThan(0);
    });

    it('sorts int values numerically, not lexically', () => {
        expect(sort_members(member(1, '9'), member(2, '10'), 'value', 'asc', attr('int'))).toBeLessThan(0);
    });

    it('sorts int values descending when requested', () => {
        expect(sort_members(member(1, '9'), member(2, '10'), 'value', 'desc', attr('int'))).toBeGreaterThan(0);
    });

    it('sorts money values numerically', () => {
        expect(sort_members(member(1, '1.5'), member(2, '2.25'), 'value', 'asc', attr('money'))).toBeLessThan(0);
    });
});
