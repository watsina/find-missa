<script setup>
  import { useRecordModal } from '@/composables';
  import DataTable from '@/components/DataTable.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import RecordActions from '@/components/RecordActions.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import ChurchModal from './ChurchModal.vue';

  /** The churches of a parish, or of a sub-parish. */
  defineProps({
    parish: { type: Object, required: true },
    /** Either "parish" or "sub-parish". */
    parishType: { type: String, required: true },
  });

  const churches = defineModel('churches', { type: Array, required: true });

  const canEdit = useAuthStore().hasPermission('churches.write');
  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(churches);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Type', value: 'type' },
    { title: 'City/Town', value: 'city' },
    { title: 'District/State', value: 'district' },
    { title: 'Coordinates', value: 'coordinates' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <v-card title="Churches">
    <template v-if="canEdit" #append>
      <PrimaryButton @click="open()">Add Church</PrimaryButton>
    </template>

    <ChurchModal
      v-if="isOpen"
      :church="recordToEdit"
      :parish="parish"
      :parish-type="parishType"
      @close="close"
      @created="add"
      @updated="replace"
    />

    <DataTable has-search :headers="headers" :items="churches">
      <template #item.actions="{ item }">
        <RecordActions
          :can-edit="canEdit"
          :name="item.name"
          :to="{ name: 'churches.show', params: { churchId: item.id } }"
          @edit="open(item)"
        />
      </template>
    </DataTable>
  </v-card>
</template>
