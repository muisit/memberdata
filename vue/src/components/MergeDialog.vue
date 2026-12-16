<script lang="ts" setup>
import { ref } from 'vue';
import type { Ref } from 'vue';
import type { Member } from '@/lib/types';
import { mergeMembersRetrieve as mergeMembersRetrieveAPI, mergeMembersSave as mergeMembersSaveAPI } from '../lib/api';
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
        attributeNames.value = result.data.config.map((attribute: any) => attribute.name);

        // per attribute: default to the side with a filled value; when both
        // are empty (or equal) default to the left (lowest id) row
        selection.value = {};
        for (const name of attributeNames.value) {
            const left = '' + (rows.value[0][name] ?? '');
            const right = '' + (rows.value[1][name] ?? '');
            selection.value[name] = right !== '' && left === '' ? 'right' : 'left';
        }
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

function mergedAttributes(): Record<string, string|number>
{
    const merged: Record<string, string|number> = {};
    for (const name of attributeNames.value) {
        const position = selection.value[name] === 'right' ? 1 : 0;
        merged[name] = rows.value[position][name] ?? '';
    }
    return merged;
}

async function submitForm()
{
    if (actionsDisabled.value) return;
    actionsDisabled.value = true;
    try {
        const result = await mergeMembersSaveAPI(survivingId(), otherId(), mergedAttributes() as Member);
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
                        <th>Keep</th>
                        <th>{{ rows[0].ID }} ({{ rows[1].ID > rows[0].ID ? 'left' : '' }})</th>
                        <th></th>
                        <th>{{ rows[1].ID }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th>ID</th>
                        <td>
                            <input type="checkbox" :checked="selection['ID'] === 'left'" @change="selection['ID'] = 'left'" />
                        </td>
                        <td>
                            <input type="checkbox" :checked="selection['ID'] === 'right'" @change="selection['ID'] = 'right'" />
                        </td>
                    </tr>
                    <tr v-for="name in attributeNames" :key="name">
                        <th>{{ name }}</th>
                        <td>
                            <input type="checkbox" :checked="selection[name] === 'left'" @change="selection[name] = 'left'" />
                            {{ side(rows[0], name) }}
                        </td>
                        <td>
                            <input type="checkbox" :checked="selection[name] === 'right'" @change="selection[name] = 'right'" />
                            {{ side(rows[1], name) }}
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