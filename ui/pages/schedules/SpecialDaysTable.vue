<script setup>
  import { computed, ref } from 'vue';
  import { mdiDeleteCircleOutline, mdiPencilOutline, mdiPlus } from '@mdi/js';
  import { http, notify } from '@/plugins';
  import { useRecordModal } from '@/composables';
  import { deleteRecord } from '@/utils/deleteRecord';
  import useAuthStore from '@/stores/useAuthStore';
  import DataTable from '@/components/DataTable.vue';
  import TimetableTimes from '@/pages/app-users/TimetableTimes.vue';
  import SpecialDayModal from './SpecialDayModal.vue';

  const props = defineProps({
    /** Either "church" or "diocese". */
    scopeType: { type: String, required: true },
    scopeId: { type: Number, required: true },
  });

  const canEdit = useAuthStore().hasPermission('schedules.write');

  const specialDays = ref([]);
  const isLoading = ref(false);
  const showPassed = ref(false);
  const { isOpen, recordToEdit, open, close } = useRecordModal(specialDays);

  const passed = computed(() => specialDays.value.filter(({ has_passed }) => has_passed));
  const visible = computed(() =>
    specialDays.value.filter(({ has_passed }) => showPassed.value || !has_passed),
  );

  // A church also shows the ones of its diocese, which are edited there.
  const isEditable = (specialDay) => canEdit && specialDay.scope_type === props.scopeType;

  const headers = [
    { title: 'When', value: 'days_label' },
    { title: 'What is different', value: 'usual_times_label' },
    { title: 'Reason', value: 'reason' },
    { title: '', value: 'actions', align: 'end' },
  ];

  async function load() {
    isLoading.value = true;

    try {
      const { data } = await http.get('/api/v1/special-days', {
        params: { [`${props.scopeType}_id`]: props.scopeId },
      });
      specialDays.value = data.data;
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isLoading.value = false;
    }
  }

  async function remove({ id, days_label, usual_times_label }) {
    const isDeleted = await deleteRecord(`/api/v1/special-days/${id}`, {
      question: `Delete “${days_label}: ${usual_times_label}”? The usual times will take place again.`,
      message: 'Special day was deleted.',
    });

    if (isDeleted) {
      load();
    }
  }

  load();
</script>

<template>
  <v-card
    :subtitle="`Holidays and dates with other times${scopeType === 'diocese' ? ' in the whole diocese' : ''}.`"
    title="Special days"
  >
    <template v-if="canEdit" #append>
      <v-btn color="primary" :prepend-icon="mdiPlus" @click="open()">Add Special Day</v-btn>
    </template>

    <SpecialDayModal
      v-if="isOpen"
      :scope-id="scopeId"
      :scope-type="scopeType"
      :special-day="recordToEdit"
      @close="close"
      @created="load"
      @updated="load"
    />

    <DataTable
      :headers="headers"
      hide-default-footer
      :items="visible"
      :items-per-page="-1"
      :loading="isLoading"
      no-data-text="There are no special days."
    >
      <template #item.days_label="{ item }">
        {{ item.days_label }}
        <v-chip v-if="item.has_passed" class="tw:ml-2" size="x-small">Passed</v-chip>
        <v-chip v-if="!item.is_active" class="tw:ml-2" size="x-small">Off</v-chip>
        <v-chip v-if="item.scope_type !== scopeType" class="tw:ml-2" color="info" size="x-small">
          Whole diocese
        </v-chip>
      </template>
      <template #item.usual_times_label="{ item }">
        {{ item.usual_times_label }}
        <TimetableTimes :schedules="item.activities" show-descriptions />
      </template>
      <template #item.actions="{ item }">
        <div v-if="isEditable(item)" class="tw:whitespace-nowrap">
          <v-btn
            :aria-label="`Edit ${item.days_label}`"
            color="primary"
            :icon="mdiPencilOutline"
            variant="text"
            @click="open(item)"
          />
          <v-btn
            :aria-label="`Delete ${item.days_label}`"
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
