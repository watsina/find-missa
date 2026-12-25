<script setup>
  import AppLayout from '@/layouts/AppLayout.vue';
  import DataTableServer from '@/components/DataTableServer.vue';
  import RecordActions from '@/components/RecordActions.vue';

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Diocese', value: 'diocese.name' },
    { title: 'City/Town', value: 'city' },
    { title: 'District/State', value: 'district' },
    { title: 'Churches', value: 'churches_count', align: 'center' },
    { title: 'Sub-parishes', value: 'sub_parishes_count', align: 'center' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Parishes</h2>
    </template>

    <v-container class="tw:py-12">
      <DataTableServer :headers="headers" url="/api/v1/parishes">
        <template #item.actions="{ item }">
          <RecordActions
            :name="item.name"
            :to="{ name: 'parishes.show', params: { parishId: item.id } }"
          />
        </template>
      </DataTableServer>
    </v-container>
  </AppLayout>
</template>
