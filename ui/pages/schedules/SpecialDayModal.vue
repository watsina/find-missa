<script setup>
  import { computed, ref, watch } from 'vue';
  import { mdiDeleteOutline, mdiPlus } from '@mdi/js';
  import { http, notify } from '@/plugins';
  import { useHolidayOptions, useRecordForm } from '@/composables';
  import { ACTIVITY_TYPES } from '@/utils/activitySearch';
  import { ACTIVITIES, DAYS } from '@/utils/scheduleOptions';
  import DateInput from '@/components/DateInput.vue';
  import FormModal from '@/components/FormModal.vue';
  import MultiTimeInput from '@/components/MultiTimeInput.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import AddedTimesInput from './AddedTimesInput.vue';
  import UsualTimesInput from './UsualTimesInput.vue';

  const props = defineProps({
    specialDay: { type: Object, default: null },
    /** Either "church" or "diocese". */
    scopeType: { type: String, required: true },
    scopeId: { type: Number, required: true },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const isChurch = props.scopeType === 'church';
  const emptyPeriod = () => ({ start: null, end: null });

  const { form, isEditing, title, submit } = useRecordForm({
    url: '/api/v1/special-days',
    label: 'Special Day',
    record: props.specialDay,
    fields: {
      scope_type: props.scopeType,
      scope_id: props.scopeId,
      kind: isChurch ? 'public-holidays' : 'periods',
      holiday_slugs: [],
      periods: [emptyPeriod()],
      days_of_week: [],
      // For new ones only, because null means everything.
      activity_type: props.specialDay ? null : 'mass',
      replaces_usual: false,
      cancelled_times: [],
      moved_times: [],
      added_times: [],
      reason: null,
      is_active: true,
    },
    emit,
  });

  const holidays = useHolidayOptions();
  const schedules = ref([]);

  if (isChurch) {
    http
      .get(`/api/v1/churches/${props.scopeId}/schedules`)
      .then(({ data }) => (schedules.value = data.data))
      .catch((error) => notify.errorFromResponse(error));
  }

  const activityTypes = [...ACTIVITY_TYPES, { value: null, title: 'Everything' }];
  const activities = computed(() =>
    ACTIVITIES.filter(({ type }) => [null, type].includes(form.activity_type)),
  );

  // The times that were chosen belong to the other activity.
  watch(
    () => form.activity_type,
    () => Object.assign(form, { cancelled_times: [], moved_times: [], added_times: [] }),
  );

  // Most periods are only one day.
  function setStart(period, start) {
    period.start = start;

    if (!period.end || period.end < start) {
      period.end = start;
    }
  }
</script>

<template>
  <FormModal
    :is-saving="form.processing"
    max-width="700"
    :title="title"
    two-columns
    @close="emit('close')"
    @submit="submit"
  >
    <v-radio-group
      v-model="form.kind"
      class="tw:sm:col-span-2"
      color="primary"
      hide-details
      inline
      label="When?"
    >
      <v-radio label="Public holidays" value="public-holidays" />
      <v-radio label="Feasts" value="feasts" />
      <v-radio label="Dates" value="periods" />
    </v-radio-group>

    <v-autocomplete
      v-if="form.kind === 'feasts'"
      v-model="form.holiday_slugs"
      chips
      class="tw:sm:col-span-2"
      :error-messages="form.errors.holiday_slugs"
      hint="Every year, on the right date."
      :items="holidays"
      label="Feasts*"
      multiple
      persistent-hint
    />
    <div v-if="form.kind === 'periods'" class="tw:space-y-3 tw:sm:col-span-2">
      <div
        v-for="(period, index) in form.periods"
        :key="index"
        class="tw:flex tw:items-start tw:gap-3"
      >
        <DateInput
          :error="form.errors[`periods.${index}.start`]"
          label="First day*"
          :model-value="period.start"
          variant="outlined"
          @update:model-value="setStart(period, $event)"
        />
        <DateInput
          v-model="period.end"
          :error="form.errors[`periods.${index}.end`]"
          label="Last day*"
          variant="outlined"
        />
        <v-btn
          v-if="form.periods.length > 1"
          aria-label="Remove these dates"
          :icon="mdiDeleteOutline"
          variant="text"
          @click="form.periods.splice(index, 1)"
        />
      </div>
      <v-btn
        :prepend-icon="mdiPlus"
        size="small"
        variant="text"
        @click="form.periods.push(emptyPeriod())"
      >
        More dates
      </v-btn>
    </div>

    <SelectInput
      v-model="form.days_of_week"
      chips
      clearable
      :error="form.errors.days_of_week"
      :hint="form.kind === 'public-holidays' ? 'Leave this empty for Monday to Friday.' : ''"
      :items="DAYS"
      label="Only on these days"
      multiple
      persistent-hint
    />
    <SelectInput
      v-model="form.activity_type"
      class="tw:self-start"
      :error="form.errors.activity_type"
      :items="activityTypes"
      label="For"
    />

    <v-radio-group
      v-model="form.replaces_usual"
      class="tw:sm:col-span-2"
      color="primary"
      :error-messages="form.errors.replaces_usual"
      hide-details="auto"
      inline
      label="What is different?"
    >
      <v-radio label="Some of the usual times" :value="false" />
      <v-radio
        :label="isChurch ? 'None of the usual times' : 'Nothing takes place'"
        :value="true"
      />
    </v-radio-group>

    <template v-if="!form.replaces_usual">
      <UsualTimesInput
        v-if="isChurch"
        v-model:cancelled="form.cancelled_times"
        v-model:moved="form.moved_times"
        class="tw:sm:col-span-2"
        :schedules="schedules"
        :special-day="form"
      />
      <MultiTimeInput
        v-else
        v-model="form.cancelled_times"
        class="tw:sm:col-span-2"
        :error="form.errors.cancelled_times"
        label="Nothing at these times"
      />
    </template>
    <AddedTimesInput
      v-if="isChurch"
      v-model="form.added_times"
      :activities="activities"
      class="tw:sm:col-span-2"
      :errors="form.errors"
      :label="form.replaces_usual ? 'Times on these days' : 'Extra times on these days'"
    />

    <TextInput
      v-model="form.reason"
      class="tw:sm:col-span-2"
      :error="form.errors.reason"
      label="Reason for visitors"
    />
    <v-checkbox
      v-if="isEditing"
      v-model="form.is_active"
      class="tw:sm:col-span-2"
      color="primary"
      density="compact"
      hide-details
      label="Use this special day"
    />
  </FormModal>
</template>
