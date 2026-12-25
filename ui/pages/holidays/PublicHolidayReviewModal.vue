<script setup>
  import { computed, ref } from 'vue';
  import { http, notify } from '@/plugins';
  import { errorMessage } from '@/utils/errorMessage';
  import dayjs from '@/utils/date';
  import DateInput from '@/components/DateInput.vue';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const props = defineProps({
    year: { type: Number, required: true },
  });

  const emit = defineEmits(['saved', 'close']);

  /** The holidays that were found, each with whether it "isSelected" to be saved. */
  const holidays = ref([]);
  const error = ref(null);
  const isLoading = ref(true);
  const isSaving = ref(false);

  const selected = computed(() => holidays.value.filter(({ isSelected }) => isSelected));

  const STATUSES = {
    new: { text: 'New', color: 'success' },
    saved: { text: 'Already saved' },
    cancelled: { text: 'You cancelled it', color: 'error' },
    changed: { text: 'Changed', color: 'warning' },
  };

  http
    .get(`/api/v1/public-holidays/review/${props.year}`)
    .then(({ data }) => {
      holidays.value = data.data.map((holiday) => ({
        ...holiday,
        isSelected: holiday.status === 'new',
      }));
    })
    .catch((exception) => (error.value = errorMessage(exception)))
    .finally(() => (isLoading.value = false));

  async function save() {
    isSaving.value = true;

    try {
      await http.post('/api/v1/public-holidays/review', { holidays: selected.value });
      notify.success('Public holidays were saved.');
      emit('saved');
      emit('close');
    } catch (exception) {
      notify.errorFromResponse(exception);
    } finally {
      isSaving.value = false;
    }
  }
</script>

<template>
  <DialogModal max-width="850" @close="emit('close')">
    <template #title>Public holidays in {{ year }}</template>

    <template #content>
      <v-skeleton-loader v-if="isLoading" type="list-item@6" />
      <v-alert v-else-if="error" color="warning" :text="error" variant="tonal" />
      <p v-else-if="!holidays.length">
        The calendar has no public holidays for {{ year }} yet. You can add them by hand.
      </p>

      <template v-else>
        <p class="tw:mb-4 tw:text-gray-700">
          Nothing is saved until you choose “Save”. You can correct names and dates first.
        </p>
        <div
          v-for="holiday in holidays"
          :key="holiday.source_uid"
          class="tw:mb-3 tw:grid tw:items-center tw:gap-2 tw:sm:grid-cols-[2.5rem_1fr_11rem_10rem]"
        >
          <v-checkbox
            v-model="holiday.isSelected"
            :aria-label="`Save ${holiday.name}`"
            color="primary"
            density="compact"
            hide-details
          />
          <TextInput
            v-model="holiday.name"
            density="compact"
            :disabled="!holiday.isSelected"
            label="Name"
          />
          <DateInput
            v-model="holiday.date"
            density="compact"
            :disabled="!holiday.isSelected"
            label="Date"
            variant="outlined"
          />
          <div class="tw:text-xs">
            <v-chip :color="STATUSES[holiday.status].color" size="x-small">
              {{ STATUSES[holiday.status].text }}
            </v-chip>
            <p v-if="holiday.status === 'changed' && holiday.saved_date !== holiday.date">
              You have {{ dayjs(holiday.saved_date).format('D MMMM') }}
            </p>
            <p v-if="holiday.is_tentative">Date not confirmed</p>
          </div>
        </div>
      </template>
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
      <PrimaryButton class="tw:ml-3" :disabled="!selected.length" :loading="isSaving" @click="save">
        Save {{ selected.length }}
      </PrimaryButton>
    </template>
  </DialogModal>
</template>
