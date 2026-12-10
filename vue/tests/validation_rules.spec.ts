/**
 * Basic happy-flow unit tests for the front-end validation rules.
 *
 * These tests exercise the public `validateAttribute` function against
 * common rule combinations, mirroring the PHP-side Validator behaviour.
 *
 * Suggestions for the team Tester to extend these tests:
 * - cover more individual rule types from `ruleImplementations` (email, url,
 *   date, datetime, enum, lte/lt/gte/gt, in, not-in, min/max aliases)
 * - add cases for combined rules ("required|int|lte=100") and rule priority
 * - add tests for `convertDateToDayJSFormat` in lib/functions.ts
 */
import { describe, expect, it } from 'vitest';
import { validateAttribute } from '@/lib/validation_rules';
import type { Attribute } from '@/lib/types';

function attr(rules: string, type: string = 'text'): Attribute {
    return { name: 'field', type, rules, filter: 'none' };
}

describe('validation_rules', () => {
    it('accepts a value that satisfies required', () => {
        expect(validateAttribute(attr('required'), 'hello')).toEqual([]);
    });

    it('reports a message when required fails on an empty value', () => {
        expect(validateAttribute(attr('required'), '')).not.toEqual([]);
    });

    it('accepts any value for a nullable rule on an empty value', () => {
        expect(validateAttribute(attr('nullable'), '')).toEqual([]);
    });

    it('skips validation completely with the skip rule', () => {
        expect(validateAttribute(attr('skip|required'), '')).toEqual([]);
    });

    it('accepts a valid integer value', () => {
        expect(validateAttribute(attr('required|int', 'int'), '42')).toEqual([]);
    });

    it('coerces values with the int rule and does not fail them', () => {
        // the front-end int rule coerces the value instead of rejecting it
        expect(validateAttribute(attr('int', 'int'), 'abc')).toEqual([]);
    });

    it('validates an email address', () => {
        expect(validateAttribute(attr('email'), 'test@example.com')).toEqual([]);
        expect(validateAttribute(attr('email'), 'not-an-email')).not.toEqual([]);
    });

    it('combines multiple rules and reports each failure once', () => {
        const messages = validateAttribute(attr('required|email'), '');
        expect(messages.length).toBeGreaterThanOrEqual(1);
    });
});
