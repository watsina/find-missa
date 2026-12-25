<script setup>
  import { ref, watch } from 'vue';
  import { mdiDeleteOutline, mdiPlus } from '@mdi/js';
  import DateInput from '@/components/DateInput.vue';
  import DialogModal from '@/components/DialogModal.vue';
  import MultiTimeInput from '@/components/MultiTimeInput.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import TimeInput from '@/components/TimeInput.vue';
  import { useHolidayOptions, useRecordForm } from '@/composables';
  import { ACTIVITY_TYPES } from '@/utils/activitySearch';
  import { DAYS } from '@/utils/scheduleOptions';

  const props = defineProps({
    override: { type: Object, default: null },
    scopeType: { type: String, required: true },
    scopeId: { type: Number, required: true },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, title, submit } = useRecordForm({
    url: '/api/v1/schedule-overrides',
    label: 'Exception',
    record: props.override,
    fields: {
      scope_type: props.scopeType,
      scope_id: props.scopeId,
      name: null,
      reason: null,
      start_date: null,
      end_date: null,
      holiday_slugs: [],
      days_of_week: [],
      action: 'exclude',
      activity_type: null,
      target_times: [],
      replacement_times: [],
      is_active: true,
    },
    emit,
  });

  const holidays = useHolidayOptions();
  const isOnFeasts = ref(form.holiday_slugs.length > 0);

  const emptyMove = () => ({ original: null, replacement: null });

  // The API refuses values of the option that isn't chosen.
  watch(isOnFeasts, () =>
    Object.assign(form, { start_date: null, end_date: null, holiday_slugs: [] }),
  );
  watch(
    () => form.action,
    (action) => {
      form.target_times = [];
      form.replacement_times = action === 'modify' ? [emptyMove()] : [];
    },
  );
</script>

<template>
  <dialog-modal max-width="700" show @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form class="tw:grid tw:gap-4 tw:sm:grid-cols-2" @submit.prevent="submit">
        <v-radio-group
          v-model="isOnFeasts"
          class="tw:sm:col-span-2"
          color="primary"
          hide-details
          inline
          label="When?"
        >
          <v-radio label="Between two dates" :value="false" />
          <v-radio label="On feasts, every year" :value="true" />
        </v-radio-group>

        <v-autocomplete
          v-if="isOnFeasts"
          v-model="form.holiday_slugs"
          chips
          class="tw:sm:col-span-2"
          :error-messages="form.errors.start_date || form.errors.holiday_slugs"
          :items="holidays"
          label="Feasts*"
          multiple
        />
        <template v-else>
          <DateInput
            v-model="form.start_date"
            :error="form.errors.start_date"
            label="First day*"
            variant="outlined"
          />
          <DateInput
            v-model="form.end_date"
            :error="form.errors.end_date"
            label="Last day*"
            variant="outlined"
          />
        </template>
        <SelectInput
          v-model="form.days_of_week"
          chips
          class="tw:sm:col-span-2"
          clearable
          :error="form.errors.days_of_week"
          :items="DAYS"
          label="Only on these days of the week"
          multiple
        />

        <v-radio-group
          v-model="form.action"
          class="tw:sm:col-span-2"
          color="primary"
          hide-details
          inline
          label="What changes?"
        >
          <v-radio label="Cancel times" value="exclude" />
          <v-radio label="Move times" value="modify" />
        </v-radio-group>
        <SelectInput
          v-model="form.activity_type"
          class="tw:sm:col-span-2"
          clearable
          :error="form.errors.activity_type"
          :items="ACTIVITY_TYPES"
          label="Only for"
          placeholder="Mass, confession and adoration"
        />

        <MultiTimeInput
          v-if="form.action === 'exclude'"
          v-model="form.target_times"
          class="tw:sm:col-span-2"
          :error="form.errors.target_times"
          hint="Leave this empty to cancel every time."
          label="Only at these times"
          persistent-hint
        />
        <div v-else class="tw:space-y-3 tw:sm:col-span-2">
          <div
            v-for="(move, index) in form.replacement_times"
            :key="index"
            class="tw:flex tw:items-start tw:gap-3"
          >
            <TimeInput
              v-model="move.original"
              :error="form.errors[`replacement_times.${index}.original`]"
              label="Usual time*"
            />
            <TimeInput
              v-model="move.replacement"
              :error="form.errors[`replacement_times.${index}.replacement`]"
              label="New time*"
            />
            <v-btn
              aria-label="Remove this time"
              :icon="mdiDeleteOutline"
              variant="text"
              @click="form.replacement_times.splice(index, 1)"
            />
          </div>
          <p v-if="form.errors.replacement_times" class="tw:text-sm tw:text-red-700">
            {{ form.errors.replacement_times[0] }}
          </p>
          <v-btn
            :prepend-icon="mdiPlus"
            size="small"
            variant="text"
            @click="form.replacement_times.push(emptyMove())"
          >
            Another time
          </v-btn>
        </div>

        <TextInput
          v-model="form.reason"
          class="tw:sm:col-span-2"
          :error="form.errors.reason"
          label="Reason for visitors"
        />
        <v-checkbox
          v-model="form.is_active"
          class="tw:sm:col-span-2"
          color="primary"
          density="compact"
          hide-details
          label="Use this exception"
        />
      </form>
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
      <PrimaryButton class="tw:ml-3" :loading="form.processing" @click="submit">Save</PrimaryButton>
    </template>
  </dialog-modal>
</template>
