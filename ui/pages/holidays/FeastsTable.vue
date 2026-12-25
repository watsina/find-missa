<script setup>
  import { computed, ref, watch } from 'vue';
  import { mdiCalendarStar, mdiDeleteCircleOutline, mdiPencilOutline } from '@mdi/js';
  import { http, notify } from '@/plugins';
  import { useRecordModal } from '@/composables';
  import { deleteRecord } from '@/utils/deleteRecord';
  import { describeHolidayDate } from '@/utils/holidayDates';
  import dayjs from '@/utils/date';
  import useAuthStore from '@/stores/useAuthStore';
  import DataTable from '@/components/DataTable.vue';
  import HolidayModal from './HolidayModal.vue';

  const props = defineProps({
    year: { type: Number, required: true },
  });

  const authStore = useAuthStore();
  const canEdit = computed(() => authStore.hasPermission('holidays.write'));
  const canChange = (holiday) => canEdit.value && (!holiday.is_shared || authStore.user.is_admin);

  const holidays = ref([]);
  const isLoading = ref(false);
  const { isOpen, recordToEdit, open, close } = useRecordModal(holidays);
  const isCustomising = ref(false);

  // In the order of the year, and the ones without a date this year last.
  const inOrder = computed(() =>
    [...holidays.value].sort((a, b) => (a.date ?? '9999').localeCompare(b.date ?? '9999')),
  );

  const headers = [
    { title: 'Date', value: 'date' },
    { title: 'Name', value: 'name' },
    { title: 'Every year', value: 'rule' },
    { title: 'On this day', value: 'effects' },
    { title: '', value: 'actions', align: 'end' },
  ];

  const effects = (holiday) =>
    [
      holiday.is_holy_day_of_obligation && 'Holy day of obligation',
      holiday.suppresses_regular_schedule && 'No regular activities',
      holiday.closes_adoration_chapels && 'Adoration chapels closed',
    ].filter(Boolean);

  async function load() {
    isLoading.value = true;

    try {
      const { data } = await http.get('/api/v1/holidays', { params: { year: props.year } });
      holidays.value = data.data;
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isLoading.value = false;
    }
  }

  function edit(holiday, customise = false) {
    isCustomising.value = customise;
    open(holiday);
  }

  async function remove(holiday) {
    const isDeleted = await deleteRecord(
      `/api/v1/holidays/${holiday.id}`,
      holiday.is_customised
        ? {
            question: `Use the shared version of ${holiday.name} again? Your changes to it will be lost.`,
            button: 'Use the shared version',
            message: 'Your country uses the shared version again.',
          }
        : { question: `Delete ${holiday.name}?`, message: 'Holiday was deleted.' },
    );

    if (isDeleted) {
      load();
    }
  }

  watch(() => props.year, load, { immediate: true });
</script>

<template>
  <div>
    <HolidayModal
      v-if="isOpen"
      :holiday="recordToEdit"
      :is-customising="isCustomising"
      @close="close"
      @created="load"
      @updated="load"
    />

    <div class="tw:mb-4 tw:flex tw:items-center tw:justify-between tw:gap-4">
      <p class="tw:text-gray-700">
        Feasts and holy days return every year. Every country starts with the shared ones, and can
        customise them.
      </p>
      <v-btn v-if="canEdit" color="primary" :prepend-icon="mdiCalendarStar" @click="edit(null)">
        Add Holiday
      </v-btn>
    </div>

    <DataTable
      has-search
      :headers="headers"
      hide-default-footer
      :items="inOrder"
      :items-per-page="-1"
      :loading="isLoading"
    >
      <template #item.date="{ item }">
        {{ item.date ? dayjs(item.date).format('ddd D MMM') : 'Not this year' }}
      </template>
      <template #item.name="{ item }">
        <span :class="{ 'tw:line-through': !item.is_observed }">{{ item.name }}</span>
        <v-chip v-if="!item.is_observed" class="tw:ml-2" color="warning" size="x-small">
          Not observed
        </v-chip>
        <v-chip v-if="item.is_customised" class="tw:ml-2" color="info" size="x-small">
          Customised
        </v-chip>
        <v-chip v-else-if="item.is_shared" class="tw:ml-2" size="x-small">Shared</v-chip>
      </template>
      <template #item.rule="{ item }">{{ describeHolidayDate(item) }}</template>
      <template #item.effects="{ item }">
        <v-chip v-for="effect in effects(item)" :key="effect" class="tw:m-0.5" size="small">
          {{ effect }}
        </v-chip>
      </template>
      <template #item.actions="{ item }">
        <div class="tw:whitespace-nowrap">
          <v-btn
            v-if="canEdit && item.is_shared"
            color="primary"
            size="small"
            variant="text"
            @click="edit(item, true)"
          >
            Customise
          </v-btn>
          <template v-if="canChange(item)">
            <v-btn
              :aria-label="`Edit ${item.name}`"
              color="primary"
              :icon="mdiPencilOutline"
              variant="text"
              @click="edit(item)"
            />
            <v-btn
              v-if="item.is_customised"
              color="primary"
              size="small"
              variant="text"
              @click="remove(item)"
            >
              Use the shared version
            </v-btn>
            <v-btn
              v-else
              :aria-label="`Delete ${item.name}`"
              color="error"
              :icon="mdiDeleteCircleOutline"
              variant="text"
              @click="remove(item)"
            />
          </template>
        </div>
      </template>
    </DataTable>
  </div>
</template>
