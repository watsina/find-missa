<script setup>
  import { ref } from 'vue';
  import { mdiEyeOutline, mdiPencilOutline } from '@mdi/js';
  import DataTableServer from '@/components/DataTableServer';
  import AppLayout from '@/layouts/AppLayout';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import { useRecordModal } from '@/composables';
  import DioceseModal from './DioceseModal.vue';

  const dioceses = ref([]);
  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(dioceses);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Type', value: 'type' },
    { title: 'Contact Email', value: 'contact_email' },
    { title: 'Website', value: 'website_url' },
    { title: 'Office Address', value: 'office_address' },
    { title: 'Number of Parishes', value: 'parishes_count', align: 'center' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <app-layout>
    <template #head>
      <h2 class="tw:text-xl tw:font-semibold tw:leading-tight tw:text-gray-800">Dioceses</h2>
    </template>
    <diocese-modal
      v-if="isOpen"
      :diocese="recordToEdit"
      @close="close"
      @created="add"
      @updated="replace"
    />
    <v-container>
      <v-row class="tw:py-12">
        <v-col class="tw:flex tw:justify-between" cols="12">
          <p class="tw:mt-2 tw:text-base tw:text-gray-700">A list of all the dioceses.</p>
          <PrimaryButton @click="open()"> Add a diocese </PrimaryButton>
        </v-col>
        <v-col cols="12">
          <data-table-server
            v-model:items="dioceses"
            :headers="headers"
            no-data-text="No dioceses have been added yet..."
            url="/api/v1/dioceses"
          >
            <template #item.name="{ item }">
              <span class="tw:capitalize">
                {{ item.name }}
              </span>
            </template>
            <template #item.actions="{ item }">
              <v-icon
                class="tw:cursor-pointer tw:mr-2"
                color="primary"
                :icon="mdiPencilOutline"
                title="Edit Diocese"
                @click="open(item)"
              ></v-icon>
              <v-btn
                color="primary"
                :icon="mdiEyeOutline"
                title="View Diocese Details"
                :to="{ name: 'dioceses.show', params: { dioceseId: item.code_name } }"
                variant="text"
              ></v-btn>
            </template>
          </data-table-server>
        </v-col>
      </v-row>
    </v-container>
  </app-layout>
</template>
