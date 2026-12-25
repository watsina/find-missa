<script setup>
  import AppLayout from '@/layouts/AppLayout.vue';
  import DataTableServer from '@/components/DataTableServer.vue';
  import RecordActions from '@/components/RecordActions.vue';

  const headers = [
    { title: 'Name', value: 'name' },
    { title: 'Type', value: 'type' },
    { title: 'Parish', value: 'parish.name' },
    { title: 'City/Town', value: 'city' },
    { title: 'District/State', value: 'district' },
    { title: '', value: 'actions' },
  ];
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Churches</h2>
    </template>

    <v-container class="tw:py-12">
      <DataTableServer :headers="headers" url="/api/v1/churches">
        <template #item.actions="{ item }">
          <RecordActions
            :name="item.name"
            :to="{ name: 'churches.show', params: { churchId: item.id } }"
          />
        </template>
      </DataTableServer>
    </v-container>
  </AppLayout>
</template>
