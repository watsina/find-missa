<script setup>
  import { ref } from 'vue';
  import DataTableServer from '@/components/DataTableServer';
  import AppLayout from '@/layouts/AppLayout';
  import { mdiPencilOutline } from '@mdi/js';
  import { useRecordModal } from '@/composables';
  import UserModal from './UserModal.vue';

  const users = ref([]);
  const { isOpen, recordToEdit, open, close, replace } = useRecordModal(users);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Email', value: 'email' },
    { title: 'Has Two Factor', value: 'two_factor_enabled' },
    { title: 'Super Admin', value: 'is_admin' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <app-layout>
    <template #head>
      <h2 class="tw:text-xl tw:font-semibold tw:leading-tight tw:text-gray-800">Users</h2>
    </template>
    <user-modal v-if="isOpen" :user="recordToEdit" @close="close" @updated="replace" />
    <v-container>
      <v-row class="tw:py-12">
        <v-col class="tw:flex tw:justify-between" cols="12">
          <p class="tw:mt-2 tw:text-base tw:text-gray-700">A list of all the users.</p>
        </v-col>
        <v-col cols="12">
          <data-table-server v-model:items="users" :headers="headers" url="/api/v1/users">
            <template #item.two_factor_enabled="{ item }">
              <v-chip :color="item.two_factor_enabled ? 'primary' : ''" size="small" variant="flat">
                {{ item.two_factor_enabled ? 'true' : 'false' }}
              </v-chip>
            </template>
            <template #item.is_admin="{ item }">
              <v-chip :color="item.is_admin ? 'primary' : ''" size="small" variant="flat">
                {{ item.is_admin ? 'true' : 'false' }}
              </v-chip>
            </template>
            <template #item.actions="{ item }">
              <v-icon color="primary" :icon="mdiPencilOutline" @click="open(item)"></v-icon>
            </template>
          </data-table-server>
        </v-col>
      </v-row>
    </v-container>
  </app-layout>
</template>
