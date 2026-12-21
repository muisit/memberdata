<script lang="ts" setup>
import { ref, watch } from 'vue';
import type { Ref } from 'vue';
import type { Member } from '@/lib/types';
import { mergeMembersRetrieve as mergeMembersRetrieveAPI, mergeMembersSave as mergeMembersSaveAPI } from '../lib/api';
import { defaultSelections, mergedAttributes } from '../lib/merge_helpers';
import { ElButton, ElCheckbox, ElDialog, ElForm, ElFormItem, ElInput } from 'element-plus';
const props = defineProps<{
    visible:boolean;
}>();
const emits = defineEmits(['onClose', 'onSave']);

const actionsDisabled = ref(false);
const id1 = ref('');
const id2 = ref('');
const errorText = ref('');
const retrieved = ref(false);
// rows: the two attribute rows (left row is always the lowest id)
const rows:Ref<Array<Record<string, string|number>>> = ref([]);
const sheetId = ref(0);
// per attribute name: which side ('left' or 'right') is kept
const selection:Ref<Record<string, string>> = ref({});
const attributeNames:Ref<Array<string>> = ref([]);

const SYSTEM_FIELDS = ['id', 'ID', 'sheet_id', 'modifier', 'modified', 'deletor', 'softdeleted'];
// all configured attributes, followed by any other attribute present in the rows
function collectAttributeNames(config: Array<any>, rows: Array<Record<string, any>>): Array<string>
{
    const names: Array<string> = (config || []).map((attribute: any) => attribute.name);
    for (const row of rows) {
        for (const key of Object.keys(row)) {
            if (!SYSTEM_FIELDS.includes(key) && !names.includes(key)) names.push(key);
        }
    }
    return names;
}

function select(name: string, position: string)
{
    selection.value = Object.assign({}, selection.value, { [name]: position });
}

function resetState()
{
    actionsDisabled.value = false;
    id1.value = '';
    id2.value = '';
    errorText.value = '';
    retrieved.value = false;
    rows.value = [];
    sheetId.value = 0;
    selection.value = {};
    attributeNames.value = [];
}

// start every merge action with a clean form
watch(() => props.visible, (visible) => {
    if (visible) resetState();
});

function closeForm()
{
    emits('onClose');
}

function side(row: Record<string, string|number>, name: string): string
{
    // a member row contains the fixed fields and one entry per attribute;
    // missing or empty values are displayed as empty
    return '' + (row[name] ?? '');
}

async function retrieveRows()
{
    if (actionsDisabled.value) return;
    errorText.value = '';
    const a = parseInt(id1.value), b = parseInt(id2.value);
    if (isNaN(a) || isNaN(b) || a <= 0 || b <= 0 || a === b) {
        errorText.value = 'Enter two different member ids';
        return;
    }
    actionsDisabled.value = true;
    try {
        const result = await mergeMembersRetrieveAPI(a, b);
        if (!result || !result.success || !result.data || !result.data.rows || result.data.rows.length !== 2) {
            errorText.value = 'One of the entered ids does not exist in the current sheet';
            actionsDisabled.value = false;
            return;
        }
        // order the rows left-to-right by ascending id
        rows.value = result.data.rows.slice().sort((x: any, y: any) => x.ID - y.ID);
        sheetId.value = result.data.sheet;
        attributeNames.value = collectAttributeNames(result.data.config, rows.value);

        // per attribute: default to the side with a filled value; when both
        // are empty (or equal) default to the left (lowest id) row
        selection.value = defaultSelections(rows.value, attributeNames.value);
        retrieved.value = true;
    }
    catch (e:any) {
        console.log(e);
        errorText.value = 'One of the entered ids does not exist in the current sheet';
    }
    actionsDisabled.value = false;
}

function isSurviving(position: number): boolean
{
    // the surviving row is the row checked at the ID attribute
    return selection.value['ID'] === (position === 0 ? 'left' : 'right');
}

function survivingId(): number
{
    return isSurviving(0) ? parseInt('' + rows.value[0].ID) : parseInt('' + rows.value[1].ID);
}

function otherId(): number
{
    return isSurviving(0) ? parseInt('' + rows.value[1].ID) : parseInt('' + rows.value[0].ID);
}

async function submitForm()
{
    if (actionsDisabled.value) return;
    actionsDisabled.value = true;
    try {
        const result = await mergeMembersSaveAPI(survivingId(), otherId(), mergedAttributes(rows.value, attributeNames.value, selection.value) as Member);
        if (!result || !result.success) {
            errorText.value = 'The merge could not be saved';
            actionsDisabled.value = false;
            return;
        }
        emits('onSave');
        emits('onClose');
    }
    catch (e:any) {
        console.log(e);
        errorText.value = 'The merge could not be saved';
    }
    actionsDisabled.value = false;
}
</script>

<template>
    <ElDialog :model-value="props.visible" title="Merge Members" :before-close="(done: any) => { closeForm(); done(false); }">
        <ElForm v-if="!retrieved">
            <ElFormItem label="First member id">
                <ElInput v-model="id1" type="number"/>
            </ElFormItem>
            <ElFormItem label="Second member id">
                <ElInput v-model="id2" type="number"/>
            </ElFormItem>
            <p class="el-form-item__error" v-if="errorText">{{ errorText }}</p>
            <ElButton type="primary" :disabled="actionsDisabled" @click="retrieveRows">Retrieve</ElButton>
        </ElForm>
        <div v-else>
            <table class="merge-table">
                <thead>
                    <tr>
                        <th>Attribute</th>
                        <th>Member {{ rows[0].ID }}</th>
                        <th>Member {{ rows[1].ID }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="name in ['ID', ...attributeNames]" :key="name">
                        <th>{{ name }}</th>
                        <td>
                            <ElCheckbox :model-value="selection[name] === 'left'" @change="select(name, 'left')">
                                {{ name === 'ID' ? rows[0].ID : side(rows[0], name) }}
                            </ElCheckbox>
                        </td>
                        <td>
                            <ElCheckbox :model-value="selection[name] === 'right'" @change="select(name, 'right')">
                                {{ name === 'ID' ? rows[1].ID : side(rows[1], name) }}
                            </ElCheckbox>
                        </td>
                    </tr>
                </tbody>
            </table>
            <p class="el-form-item__error" v-if="errorText">{{ errorText }}</p>
        </div>
        <template #footer>
            <span class="dialog-footer">
                <ElButton type="warning" :disabled="actionsDisabled" @click="closeForm">Cancel</ElButton>
                <ElButton type="primary" :disabled="actionsDisabled || !retrieved" @click="submitForm">Merge</ElButton>
            </span>
        </template>
    </ElDialog>
</template>