<script setup>
  import AppLayout from '@/layouts/AppLayout.vue';
  import DataTableServer from '@/components/DataTableServer.vue';

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Email', value: 'email' },
    { title: 'Phone', value: 'phone' },
    { title: 'Parish', value: 'parish.name' },
  ];
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Priests</h2>
    </template>

    <v-container class="tw:py-12">
      <DataTableServer :headers="headers" url="/api/v1/priests" />
    </v-container>
  </AppLayout>
</template>
