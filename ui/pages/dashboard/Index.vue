<script setup>
  import { ref } from 'vue';
  import { http, notify } from '@/plugins';
  import AppLayout from '@/layouts/AppLayout.vue';
  import ImportModal from '@/components/ImportModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import ActionLogs from './ActionLogs.vue';
  import MissingTimes from './MissingTimes.vue';
  import PublicHolidayReminders from './PublicHolidayReminders.vue';

  const authStore = useAuthStore();

  const dashboard = ref(null);
  const isImporting = ref(false);

  const CARDS = [
    { stat: 'dioceses', title: 'Dioceses', page: 'dioceses' },
    { stat: 'parishes', title: 'Parishes', page: 'parishes' },
    { stat: 'subParishes', title: 'Sub-parishes', page: 'sub-parishes' },
    { stat: 'churches', title: 'Churches', page: 'churches' },
    { stat: 'priests', title: 'Priests', page: 'priests' },
    // Schedules are on the page of their church.
    { stat: 'schedules', title: 'Schedules', page: 'churches' },
  ];

  const load = () =>
    http
      .get('/api/v1/dashboard')
      .then(({ data }) => (dashboard.value = data))
      .catch((error) => notify.errorFromResponse(error));

  load();
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Dashboard</h2>
    </template>

    <ImportModal v-if="isImporting" @close="isImporting = false" @imported="load" />

    <v-container class="tw:space-y-6 tw:py-8">
      <div class="tw:flex tw:justify-end tw:gap-2">
        <PrimaryButton v-if="authStore.hasPermission('data.import')" @click="isImporting = true">
          Import
        </PrimaryButton>
        <PrimaryButton
          v-if="authStore.hasPermission('data.export')"
          download
          href="/api/v1/churches-export"
        >
          Export to Excel
        </PrimaryButton>
      </div>

      <PublicHolidayReminders
        v-if="dashboard?.public_holidays"
        :missing-years="dashboard.public_holidays.missing_years"
        :unconfirmed="dashboard.public_holidays.unconfirmed"
      />

      <MissingTimes v-if="dashboard?.missing_times.length" :holidays="dashboard.missing_times" />

      <div class="tw:grid tw:gap-6 tw:sm:grid-cols-2 tw:md:grid-cols-3">
        <v-card v-for="{ stat, title, page } in CARDS" :key="stat" :subtitle="title">
          <template #title>{{ dashboard?.stats[stat] ?? '…' }}</template>
          <v-card-actions v-if="authStore.hasPermission(`${page}.read`)">
            <v-btn color="primary" :to="{ name: `${page}.index` }">View all</v-btn>
          </v-card-actions>
        </v-card>
      </div>

      <ActionLogs v-if="authStore.hasPermission('action-logs.read')" />
    </v-container>
  </AppLayout>
</template>
