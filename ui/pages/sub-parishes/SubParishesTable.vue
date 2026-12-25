<script setup>
  import { useRecordModal } from '@/composables';
  import DataTable from '@/components/DataTable.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import RecordActions from '@/components/RecordActions.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import SubParishModal from './SubParishModal.vue';

  /** The sub-parishes of a parish. */
  defineProps({
    parish: { type: Object, required: true },
  });

  const subParishes = defineModel('subParishes', { type: Array, required: true });

  const canEdit = useAuthStore().hasPermission('sub-parishes.write');
  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(subParishes);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'City/Town', value: 'city' },
    { title: 'District/State', value: 'district' },
    { title: 'Contact Email', value: 'contact_email' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <v-card title="Sub-parishes">
    <template v-if="canEdit" #append>
      <PrimaryButton @click="open()">Add Sub-parish</PrimaryButton>
    </template>

    <SubParishModal
      v-if="isOpen"
      :parish="parish"
      :sub-parish="recordToEdit"
      @close="close"
      @created="add"
      @updated="replace"
    />

    <DataTable has-search :headers="headers" :items="subParishes">
      <template #item.actions="{ item }">
        <RecordActions
          :can-edit="canEdit"
          :name="item.name"
          :to="{ name: 'sub-parishes.show', params: { subParishId: item.id } }"
          @edit="open(item)"
        />
      </template>
    </DataTable>
  </v-card>
</template>
