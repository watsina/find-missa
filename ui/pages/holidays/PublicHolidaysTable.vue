<script setup>
  import { computed, ref, watch } from 'vue';
  import {
    mdiCalendarPlus,
    mdiCalendarSearch,
    mdiDeleteCircleOutline,
    mdiPencilOutline,
  } from '@mdi/js';
  import { http, notify } from '@/plugins';
  import { useRecordModal } from '@/composables';
  import { deleteRecord } from '@/utils/deleteRecord';
  import dayjs from '@/utils/date';
  import useAuthStore from '@/stores/useAuthStore';
  import DataTable from '@/components/DataTable.vue';
  import PublicHolidayModal from './PublicHolidayModal.vue';
  import PublicHolidayReviewModal from './PublicHolidayReviewModal.vue';

  const props = defineProps({
    year: { type: Number, required: true },
  });

  const authStore = useAuthStore();
  const canEdit = computed(() => authStore.hasPermission('holidays.write'));

  const holidays = ref([]);
  const isLoading = ref(false);
  const isReviewing = ref(false);
  const { isOpen, recordToEdit, open, close } = useRecordModal(holidays);

  const headers = [
    { title: 'Date', value: 'date' },
    { title: 'Name', value: 'name' },
    { title: '', value: 'actions', align: 'end' },
  ];

  async function load() {
    isLoading.value = true;

    try {
      const { data } = await http.get('/api/v1/public-holidays', { params: { year: props.year } });
      holidays.value = data.data;
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isLoading.value = false;
    }
  }

  async function restore(holiday) {
    try {
      await http.put(`/api/v1/public-holidays/${holiday.id}`, {
        ...holiday,
        is_cancelled: false,
        cancellation_reason: null,
      });
      notify.success(`${holiday.name} is a public holiday again.`);
      load();
    } catch (error) {
      notify.errorFromResponse(error);
    }
  }

  async function remove(holiday) {
    const isDeleted = await deleteRecord(`/api/v1/public-holidays/${holiday.id}`, {
      question: `Delete ${holiday.name}? If it doesn't take place this year, you can also edit it and cancel it.`,
      message: 'Public holiday was deleted.',
    });

    if (isDeleted) {
      load();
    }
  }

  watch(() => props.year, load, { immediate: true });
</script>

<template>
  <div>
    <PublicHolidayModal
      v-if="isOpen"
      :holiday="recordToEdit"
      @close="close"
      @created="load"
      @updated="load"
    />
    <PublicHolidayReviewModal
      v-if="isReviewing"
      :year="year"
      @close="isReviewing = false"
      @saved="load"
    />

    <div class="tw:mb-4 tw:flex tw:flex-wrap tw:items-center tw:justify-between tw:gap-4">
      <p class="tw:text-gray-700">
        Days off work in {{ year }}. On these days, churches use their times for public holidays.
      </p>
      <div v-if="canEdit" class="tw:flex tw:gap-2">
        <v-btn :prepend-icon="mdiCalendarPlus" variant="outlined" @click="open()">Add</v-btn>
        <v-btn color="primary" :prepend-icon="mdiCalendarSearch" @click="isReviewing = true">
          Find for {{ year }}
        </v-btn>
      </div>
    </div>

    <DataTable
      :headers="headers"
      hide-default-footer
      :items="holidays"
      :items-per-page="-1"
      :loading="isLoading"
      no-data-text="No public holidays have been saved for this year yet."
    >
      <template #item.date="{ item }">{{ dayjs(item.date).format('dddd D MMMM') }}</template>
      <template #item.name="{ item }">
        <span :class="{ 'tw:line-through': item.is_cancelled }">{{ item.name }}</span>
        <v-chip v-if="item.is_cancelled" class="tw:ml-2" color="error" size="x-small">
          Cancelled{{ item.cancellation_reason ? `: ${item.cancellation_reason}` : '' }}
        </v-chip>
        <v-chip v-else-if="item.is_tentative" class="tw:ml-2" color="warning" size="x-small">
          Date not confirmed
        </v-chip>
      </template>
      <template #item.actions="{ item }">
        <template v-if="canEdit">
          <v-btn
            v-if="item.is_cancelled"
            color="primary"
            size="small"
            variant="text"
            @click="restore(item)"
          >
            Restore
          </v-btn>
          <v-btn
            :aria-label="`Edit ${item.name}`"
            color="primary"
            :icon="mdiPencilOutline"
            variant="text"
            @click="open(item)"
          />
          <v-btn
            :aria-label="`Delete ${item.name}`"
            color="error"
            :icon="mdiDeleteCircleOutline"
            variant="text"
            @click="remove(item)"
          />
        </template>
      </template>
    </DataTable>
  </div>
</template>
