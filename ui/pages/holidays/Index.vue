<script setup>
  import { ref } from 'vue';
  import { useRoute } from 'vue-router';
  import AppLayout from '@/layouts/AppLayout';
  import SelectInput from '@/components/SelectInput.vue';
  import FeastsTable from './FeastsTable.vue';
  import PublicHolidaysTable from './PublicHolidaysTable.vue';

  const thisYear = new Date().getFullYear();
  const years = Array.from({ length: 7 }, (_, index) => thisYear - 1 + index);

  // The dashboard links to the public holidays of one year.
  const { query } = useRoute();
  const year = ref(Number(query.year) || thisYear);
  const tab = ref(query.tab === 'public' ? 'public' : 'feasts');
</script>

<template>
  <app-layout>
    <template #head>
      <h2 class="tw:text-xl tw:font-semibold tw:leading-tight tw:text-gray-800">Holidays</h2>
    </template>

    <v-container class="tw:py-8">
      <div class="tw:mb-6 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-4">
        <v-tabs v-model="tab" color="primary">
          <v-tab value="feasts">Feasts</v-tab>
          <v-tab value="public">Public holidays</v-tab>
        </v-tabs>
        <SelectInput
          v-model="year"
          class="tw:max-w-32"
          density="compact"
          :items="years"
          label="Year"
        />
      </div>

      <v-tabs-window v-model="tab">
        <v-tabs-window-item value="feasts">
          <FeastsTable :year="year" />
        </v-tabs-window-item>
        <v-tabs-window-item value="public">
          <PublicHolidaysTable :year="year" />
        </v-tabs-window-item>
      </v-tabs-window>
    </v-container>
  </app-layout>
</template>
