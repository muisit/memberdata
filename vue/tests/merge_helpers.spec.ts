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
    it('defaults to the side that has a value, else to the left', () => {
        const rows = [
            { ID: 10, name: '', city: 'Utrecht', phone: 'a', remark: '' },
            { ID: 11, name: 'Pete', city: '', phone: 'b', remark: '' }
        ];
        const selection = defaultSelections(rows, ['name', 'city', 'phone', 'remark']);
        expect(selection).toEqual({ ID: 'left', name: 'right', city: 'left', phone: 'left', remark: 'left' });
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