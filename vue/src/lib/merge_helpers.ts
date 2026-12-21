/**
 * Pure helpers for the member merge dialog.
 *
 * Suggestions for the team Tester to extend these tests:
 * - cover rows with numeric versus string values for the same attribute
 * - cover attribute names containing characters that are significant for
 *   the ID key ('ID', 'id')
 */

// the key under which the row id is exposed to child plugins
export const MERGE_ID_KEY = 'ID';

/**
 * Determine per attribute which side of the merge table is kept by
 * default: the side that has a value; when both sides have a value, or
 * both are empty, the left (lowest id) row. The ID entry selects the
 * surviving member and always defaults to the left row.
 */
export function defaultSelections(
    rows: Array<Record<string, string|number|null|undefined>>,
    attributeNames: Array<string>
): Record<string, string>
{
    const selection: Record<string, string> = { [MERGE_ID_KEY]: 'left' };
    for (const name of attributeNames) {
        const left = '' + (rows[0]?.[name] ?? '');
        const right = '' + (rows[1]?.[name] ?? '');
        selection[name] = left === '' && right !== '' ? 'right' : 'left';
    }
    return selection;
}

/**
 * Build the merged attribute values from the two rows given the per
 * attribute side selection.
 */
export function mergedAttributes(
    rows: Array<Record<string, string|number|null|undefined>>,
    attributeNames: Array<string>,
    selection: Record<string, string>
): Record<string, string|number|null|undefined>
{
    const merged: Record<string, string|number|null|undefined> = {};
    for (const name of attributeNames) {
        const position = selection[name] === 'right' ? 1 : 0;
        merged[name] = rows[position]?.[name] ?? '';
    }
    return merged;
}
