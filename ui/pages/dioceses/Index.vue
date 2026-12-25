<script setup>
  import { ref } from 'vue';
  import { useRecordModal } from '@/composables';
  import AppLayout from '@/layouts/AppLayout.vue';
  import DataTableServer from '@/components/DataTableServer.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import RecordActions from '@/components/RecordActions.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import DioceseModal from './DioceseModal.vue';

  const canEdit = useAuthStore().hasPermission('dioceses.write');

  const dioceses = ref([]);
  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(dioceses);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Type', value: 'type' },
    { title: 'Contact Email', value: 'contact_email' },
    { title: 'Website', value: 'website_url' },
    { title: 'Office Address', value: 'office_address' },
    { title: 'Parishes', value: 'parishes_count', align: 'center' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Dioceses</h2>
    </template>

    <DioceseModal
      v-if="isOpen"
      :diocese="recordToEdit"
      @close="close"
      @created="add"
      @updated="replace"
    />

    <v-container class="tw:py-12">
      <div v-if="canEdit" class="tw:mb-4 tw:text-right">
        <PrimaryButton @click="open()">Add Diocese</PrimaryButton>
      </div>

      <DataTableServer v-model:items="dioceses" :headers="headers" url="/api/v1/dioceses">
        <template #item.actions="{ item }">
          <RecordActions
            :can-edit="canEdit"
            :name="item.name"
            :to="{ name: 'dioceses.show', params: { dioceseId: item.code_name } }"
            @edit="open(item)"
          />
        </template>
      </DataTableServer>
    </v-container>
  </AppLayout>
</template>
