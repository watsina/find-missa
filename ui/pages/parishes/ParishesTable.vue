<script setup>
  import { useRecordModal } from '@/composables';
  import DataTable from '@/components/DataTable.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import RecordActions from '@/components/RecordActions.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import ParishModal from './ParishModal.vue';

  /** The parishes of a diocese. */
  defineProps({
    diocese: { type: Object, required: true },
  });

  const parishes = defineModel('parishes', { type: Array, required: true });

  const canEdit = useAuthStore().hasPermission('parishes.write');
  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(parishes);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'City/Town', value: 'city' },
    { title: 'District/State', value: 'district' },
    { title: 'Contact Email', value: 'contact_email' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <v-card title="Parishes">
    <template v-if="canEdit" #append>
      <PrimaryButton @click="open()">Add Parish</PrimaryButton>
    </template>

    <ParishModal
      v-if="isOpen"
      :diocese="diocese"
      :parish="recordToEdit"
      @close="close"
      @created="add"
      @updated="replace"
    />

    <DataTable has-search :headers="headers" :items="parishes">
      <template #item.actions="{ item }">
        <RecordActions
          :can-edit="canEdit"
          :name="item.name"
          :to="{ name: 'parishes.show', params: { parishId: item.id } }"
          @edit="open(item)"
        />
      </template>
    </DataTable>
  </v-card>
</template>
