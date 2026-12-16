/**
 * Unit tests for the merge helpers used by the member merge dialog.
 *
 * These tests verify the default selection rules (approved for MD-8) and
 * the merge of attribute values into a single result row.
 *
 * Suggestions for the team Tester to extend these tests:
 * - cover the full attribute set of a real sheet configuration (EVA
 *   attributes have arbitrary names)
 * - add a case where both sides are filled but differ, verifying the
 *   explicit selection wins over the default
 */
import { describe, expect, it } from 'vitest';
import { defaultSelections, mergedAttributes } from '@/lib/merge_helpers';

describe('merge_helpers', () => {
    it('defaults to the side with a filled value', () => {
        const rows = [
            { ID: 10, name: '', city: 'Utrecht' },
            { ID: 11, name: 'Pete', city: '' }
        ];
        const selection = defaultSelections(rows, ['name', 'city']);
        expect(selection['name']).toBe('right');
        expect(selection['city']).toBe('left');
    });

    it('defaults to the left (lowest id) row when both sides are empty or equal', () => {
        const rows = [
            { ID: 10, name: 'Pete', remark: '' },
            { ID: 11, name: 'Pete', remark: '' }
        ];
        const selection = defaultSelections(rows, ['name', 'remark']);
        expect(selection['name']).toBe('left');
        expect(selection['remark']).toBe('left');
    });

    it('never defaults the ID attribute', () => {
        const rows = [
            { ID: 10, name: 'a' },
            { ID: 11, name: 'b' }
        ];
        const selection = defaultSelections(rows, ['ID']);
        expect('ID' in selection).toBe(false);
    });

    it('merges the values of the selected side per attribute', () => {
        const rows = [
            { ID: 10, name: '', city: 'Utrecht', phone: '0612' },
            { ID: 11, name: 'Pete', city: '', phone: '0634' }
        ];
        const merged = mergedAttributes(rows, ['name', 'city', 'phone'], { name: 'right', city: 'left', phone: 'right' });
        expect(merged).toEqual({ name: 'Pete', city: 'Utrecht', phone: '0634' });
    });
});