<script setup>
  import { computed, ref } from 'vue';
  import { mdiDeleteCircleOutline, mdiPencilOutline, mdiPlus } from '@mdi/js';
  import { http, notify } from '@/plugins';
  import { useRecordModal } from '@/composables';
  import { ACTIVITY_TYPES } from '@/utils/activitySearch';
  import { deleteRecord } from '@/utils/deleteRecord';
  import { SEASONS } from '@/utils/scheduleOptions';
  import dayjs from '@/utils/date';
  import useAuthStore from '@/stores/useAuthStore';
  import DataTable from '@/components/DataTable.vue';
  import ScheduleModal from './ScheduleModal.vue';

  const props = defineProps({
    churchId: { type: Number, required: true },
  });

  const url = `/api/v1/churches/${props.churchId}/schedules`;
  const canEdit = useAuthStore().hasPermission('schedules.write');

  const schedules = ref([]);
  const isLoading = ref(false);
  const type = ref('mass');
  const showPassed = ref(false);
  const { isOpen, recordToEdit, open, close } = useRecordModal(schedules);

  const headers = [
    { title: 'When', value: 'days_label' },
    { title: 'Time', value: 'time' },
    { title: 'Activity', value: 'activity_label' },
    { title: 'Language', value: 'language' },
    { title: 'Details', value: 'details' },
    { title: '', value: 'actions', align: 'end' },
  ];

  const passed = computed(() => ofType(type.value).filter(({ has_passed }) => has_passed));
  const visible = computed(() =>
    ofType(type.value).filter(({ has_passed }) => showPassed.value || !has_passed),
  );

  function ofType(value) {
    return schedules.value.filter((schedule) => schedule.type === value);
  }

  const date = (value) => dayjs(value).format('D MMM YYYY');

  const details = (schedule) =>
    [
      schedule.has_passed && 'Passed',
      schedule.effective_from && `From ${date(schedule.effective_from)}`,
      schedule.effective_until && `Until ${date(schedule.effective_until)}`,
      schedule.season &&
        `Replaces the usual times in ${SEASONS.find(({ value }) => value === schedule.season).title}`,
      schedule.day_pattern === 'feast' && !schedule.replaces_regular && 'Next to the usual times',
      schedule.note,
    ]
      .filter(Boolean)
      .join(' · ');

  async function load() {
    isLoading.value = true;

    try {
      const { data } = await http.get(url);
      schedules.value = data.data;
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isLoading.value = false;
    }
  }

  async function remove(schedule) {
    const isDeleted = await deleteRecord(`/api/v1/schedules/${schedule.id}`, {
      question: `Delete ${schedule.activity_label} at ${schedule.start_time}, ${schedule.days_label}?`,
      message: 'Schedule was deleted.',
    });

    if (isDeleted) {
      load();
    }
  }

  load();
</script>

<template>
  <v-card title="Schedules">
    <template v-if="canEdit" #append>
      <v-btn color="primary" :prepend-icon="mdiPlus" @click="open()">Add Schedule</v-btn>
    </template>

    <ScheduleModal
      v-if="isOpen"
      :schedule="recordToEdit"
      :type="type"
      :url="url"
      @close="close"
      @created="load"
      @updated="load"
    />

    <v-tabs v-model="type" color="primary">
      <v-tab v-for="{ value, title } in ACTIVITY_TYPES" :key="value" :value="value">
        {{ title }} ({{ ofType(value).filter(({ has_passed }) => !has_passed).length }})
      </v-tab>
    </v-tabs>

    <DataTable
      :headers="headers"
      hide-default-footer
      :items="visible"
      :items-per-page="-1"
      :loading="isLoading"
      no-data-text="Nothing is scheduled yet."
    >
      <template #item.time="{ item }">
        {{ item.start_time }}{{ item.end_time ? ` - ${item.end_time}` : '' }}
      </template>
      <template #item.details="{ item }">{{ details(item) }}</template>
      <template #item.actions="{ item }">
        <div v-if="canEdit" class="tw:whitespace-nowrap">
          <v-btn
            :aria-label="`Edit ${item.days_label} ${item.start_time}`"
            color="primary"
            :icon="mdiPencilOutline"
            variant="text"
            @click="open(item)"
          />
          <v-btn
            :aria-label="`Delete ${item.days_label} ${item.start_time}`"
            color="error"
            :icon="mdiDeleteCircleOutline"
            variant="text"
            @click="remove(item)"
          />
        </div>
      </template>
    </DataTable>

    <v-card-actions v-if="passed.length">
      <v-btn size="small" variant="text" @click="showPassed = !showPassed">
        {{ showPassed ? 'Hide' : 'Show' }} {{ passed.length }} that passed
      </v-btn>
    </v-card-actions>
  </v-card>
</template>
