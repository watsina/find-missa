<script setup>
  import { computed } from 'vue';
  import DateInput from '@/components/DateInput.vue';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import TimeInput from '@/components/TimeInput.vue';
  import { useHolidayOptions, useRecordForm } from '@/composables';
  import { ACTIVITIES, DAYS, DAY_PATTERNS, SEASONS, WEEKS } from '@/utils/scheduleOptions';

  const props = defineProps({
    schedule: { type: Object, default: null },
    /** The type of a new schedule: mass, confession or adoration. */
    type: { type: String, default: 'mass' },
    /** Where the API adds a schedule for this church. */
    url: { type: String, required: true },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, title, submit } = useRecordForm({
    url: props.schedule ? '/api/v1/schedules' : props.url,
    label: 'Schedule',
    record: props.schedule,
    fields: {
      activity_type_description: props.type,
      start_time: null,
      end_time: null,
      language: 'English',
      note: null,
      day_pattern: 'weekdays',
      days_of_week: [],
      week_of_month: 1,
      date: null,
      holiday_slug: null,
      year: null,
      replaces_regular: true,
      season: null,
      effective_from: null,
      effective_until: null,
    },
    emit,
  });

  const holidays = useHolidayOptions();

  const isMass = computed(
    () => ACTIVITIES.find(({ value }) => value === form.activity_type_description).type === 'mass',
  );
  const uses = (...patterns) => patterns.includes(form.day_pattern);

  const thisYear = new Date().getFullYear();
  const years = [
    { title: 'Every year', value: null },
    ...[0, 1, 2].map((add) => ({ title: `Only in ${thisYear + add}`, value: thisYear + add })),
  ];
</script>

<template>
  <dialog-modal max-width="700" show @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form class="tw:grid tw:gap-4 tw:sm:grid-cols-2" @submit.prevent="submit">
        <SelectInput
          v-model="form.activity_type_description"
          class="tw:sm:col-span-2"
          :error="form.errors.activity_type_description"
          :items="ACTIVITIES"
          label="What is it?*"
        />

        <SelectInput
          v-model="form.day_pattern"
          class="tw:sm:col-span-2"
          :error="form.errors.day_pattern"
          :items="DAY_PATTERNS"
          label="When?*"
        />
        <SelectInput
          v-if="uses('monthly-nth')"
          v-model="form.week_of_month"
          :error="form.errors.week_of_month"
          :items="WEEKS"
          label="Which week?*"
        />
        <SelectInput
          v-if="uses('specific', 'monthly-nth', 'public-holiday')"
          v-model="form.days_of_week"
          chips
          :class="{ 'tw:sm:col-span-2': !uses('monthly-nth') }"
          :error="form.errors.days_of_week"
          :hint="uses('public-holiday') ? 'Leave this empty for Monday to Friday.' : ''"
          :items="DAYS"
          :label="uses('public-holiday') ? 'Days' : 'Days*'"
          multiple
          persistent-hint
        />
        <template v-if="uses('feast')">
          <v-autocomplete
            v-model="form.holiday_slug"
            :error-messages="form.errors.holiday_slug"
            :items="holidays"
            label="Feast*"
          />
          <SelectInput v-model="form.year" :error="form.errors.year" :items="years" label="Year" />
          <v-checkbox
            v-model="form.replaces_regular"
            class="tw:sm:col-span-2"
            color="primary"
            density="compact"
            hide-details
            label="The usual times don't take place on this day"
          />
        </template>
        <DateInput
          v-if="uses('date')"
          v-model="form.date"
          class="tw:sm:col-span-2"
          :error="form.errors.date"
          label="Date*"
          variant="outlined"
        />

        <TimeInput v-model="form.start_time" :error="form.errors.start_time" label="Start time*" />
        <TimeInput
          v-model="form.end_time"
          clearable
          :error="form.errors.end_time"
          :label="isMass ? 'End time (visitors don\'t see it)' : 'End time'"
        />

        <TextInput v-model="form.language" :error="form.errors.language" label="Language" />
        <TextInput v-model="form.note" :error="form.errors.note" label="Note for visitors" />

        <template v-if="!uses('date')">
          <SelectInput
            v-if="!uses('feast', 'public-holiday')"
            v-model="form.season"
            class="tw:sm:col-span-2"
            clearable
            :error="form.errors.season"
            hint="In this season, it replaces the usual times on the same days."
            :items="SEASONS"
            label="Only in a season"
            persistent-hint
          />
          <DateInput
            v-model="form.effective_from"
            clearable
            :error="form.errors.effective_from"
            label="First day"
            variant="outlined"
          />
          <DateInput
            v-model="form.effective_until"
            clearable
            :error="form.errors.effective_until"
            label="Last day"
            variant="outlined"
          />
        </template>
      </form>
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
      <PrimaryButton class="tw:ml-3" :loading="form.processing" @click="submit">Save</PrimaryButton>
    </template>
  </dialog-modal>
</template>
