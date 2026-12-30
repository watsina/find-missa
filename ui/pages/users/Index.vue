<script setup>
  import { ref } from 'vue';
  import { useRecordModal } from '@/composables';
  import AppLayout from '@/layouts/AppLayout.vue';
  import DataTableServer from '@/components/DataTableServer.vue';
  import RecordActions from '@/components/RecordActions.vue';
  import UserModal from './UserModal.vue';

  const users = ref([]);
  const { isOpen, recordToEdit, open, close, replace } = useRecordModal(users);

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Email', value: 'email' },
    { title: 'Two-factor authentication', value: 'two_factor_enabled' },
    { title: 'Super admin', value: 'is_admin' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Users</h2>
    </template>

    <UserModal v-if="isOpen" :user="recordToEdit" @close="close" @updated="replace" />

    <v-container class="tw:py-12">
      <DataTableServer v-model:items="users" :headers="headers" url="/api/v1/users">
        <template #item.two_factor_enabled="{ item }">
          {{ item.two_factor_enabled ? 'On' : 'Off' }}
        </template>
        <template #item.is_admin="{ item }">{{ item.is_admin ? 'Yes' : 'No' }}</template>
        <template #item.actions="{ item }">
          <RecordActions can-edit :name="item.name" @edit="open(item)" />
        </template>
      </DataTableServer>
    </v-container>
  </AppLayout>
</template>
