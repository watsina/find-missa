<script setup>
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import DataTable from '@/components/DataTable.vue';
  import { useRecordModal } from '@/composables';
  import PriestModal from './PriestModal.vue';
  import { mdiPencilOutline } from '@mdi/js';

  defineProps({
    isFetching: Boolean,
    parish: { type: Object, default: null },
  });

  const priests = defineModel('priests', { type: Array, default: () => [] });

  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(priests);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Email', value: 'email' },
    { title: 'Phone', value: 'phone' },
    { title: 'Parish', value: 'parish' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <v-row>
    <PriestModal
      v-if="isOpen"
      :parish="parish"
      :priest="recordToEdit"
      @close="close"
      @created="add"
      @updated="replace"
    />

    <v-col class="tw:flex tw:justify-between" cols="12">
      <p class="tw:mt-2 tw:text-base tw:text-gray-700">A list of all the priests.</p>
      <PrimaryButton v-if="parish?.id" @click="open()"> Add Priest</PrimaryButton>
    </v-col>
    <v-col cols="12">
      <data-table has-search :headers="headers" :items="priests || []">
        <template #item.parish="{ item }">
          {{
            item?.parish?.id
              ? `${item?.parish?.name} - ${item?.parish?.city}`
              : `${parish?.name} - ${parish?.city}`
          }}
        </template>
        <template #item.actions="{ item }">
          <v-icon
            v-if="parish?.id"
            color="primary"
            :icon="mdiPencilOutline"
            @click="open(item)"
          ></v-icon>
        </template>
      </data-table>
    </v-col>
  </v-row>
</template>
