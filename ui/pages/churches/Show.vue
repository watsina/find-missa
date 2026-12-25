<script setup>
  import { ref } from 'vue';
  import { http, notify } from '@/plugins';
  import useAuthStore from '@/stores/useAuthStore';
  import AppLayout from '@/layouts/AppLayout';
  import OverridesTable from '@/pages/schedules/OverridesTable.vue';
  import SchedulesTable from '@/pages/schedules/SchedulesTable.vue';
  import ChurchDetails from './ChurchDetails.vue';

  const props = defineProps({
    churchId: { type: [String, Number], required: true },
  });

  const church = ref(null);
  const isLoading = ref(true);
  const canSeeSchedules = useAuthStore().hasPermission('schedules.read');

  http
    .get(`/api/v1/churches/${props.churchId}`)
    .then(({ data }) => (church.value = data.data))
    .catch((error) => notify.errorFromResponse(error))
    .finally(() => (isLoading.value = false));
</script>

<template>
  <app-layout>
    <template #head>
      <h2>Church Details</h2>
    </template>

    <v-container>
      <v-skeleton-loader v-if="isLoading" type="card, table" />
      <p v-else-if="!church">No church found</p>
      <div v-else class="tw:space-y-6 tw:py-4">
        <ChurchDetails v-model:church="church" />
        <template v-if="canSeeSchedules">
          <SchedulesTable :church-id="church.id" />
          <OverridesTable :scope-id="church.id" scope-type="church" />
        </template>
      </div>
    </v-container>
  </app-layout>
</template>
