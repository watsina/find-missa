<script setup>
  import { useRecordModal } from '@/composables';
  import DataTable from '@/components/DataTable.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import RecordActions from '@/components/RecordActions.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import PriestModal from './PriestModal.vue';

  /** The priests of a parish. */
  defineProps({
    parish: { type: Object, required: true },
  });

  const priests = defineModel('priests', { type: Array, required: true });

  const canEdit = useAuthStore().hasPermission('priests.write');
  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(priests);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Email', value: 'email' },
    { title: 'Phone', value: 'phone' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <v-card title="Priests">
    <template v-if="canEdit" #append>
      <PrimaryButton @click="open()">Add Priest</PrimaryButton>
    </template>

    <PriestModal
      v-if="isOpen"
      :parish="parish"
      :priest="recordToEdit"
      @close="close"
      @created="add"
      @updated="replace"
    />

    <DataTable has-search :headers="headers" :items="priests">
      <template #item.actions="{ item }">
        <RecordActions :can-edit="canEdit" :name="item.name" @edit="open(item)" />
      </template>
    </DataTable>
  </v-card>
</template>
