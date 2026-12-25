<script setup>
  import { computed, watch } from 'vue';
  import { pick } from 'lodash';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';
  import {
    MONTHS,
    OCCURRENCES,
    WEEKDAYS,
    occurrenceOf,
    withOccurrence,
  } from '@/utils/holidayDates';
  import useAuthStore from '@/stores/useAuthStore';

  const props = defineProps({
    holiday: { type: Object, default: null },
    /** Make a version of a shared holiday for the current country. */
    isCustomising: { type: Boolean, default: false },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const isAdmin = !!useAuthStore().user?.is_admin;

  const defaults = {
    name: '',
    description: '',
    type: 'fixed',
    fixed_month: null,
    fixed_day: null,
    easter_offset_days: null,
    computation_rule: null,
    liturgical_color: 'white',
    is_holy_day_of_obligation: false,
    is_observed: true,
    suppresses_regular_schedule: false,
    closes_adoration_chapels: false,
  };

  const { form, isEditing, title, submit } = props.isCustomising
    ? useRecordForm({
        url: `/api/v1/holidays/${props.holiday.id}/customise`,
        label: `${props.holiday.name} for your country`,
        record: null,
        fields: pick(props.holiday, Object.keys(defaults)),
        emit,
      })
    : useRecordForm({
        url: '/api/v1/holidays',
        label: 'Holiday',
        record: props.holiday,
        fields: props.holiday ? defaults : { ...defaults, is_shared: false },
        emit,
      });

  const TYPES = [
    { title: 'The same date every year', value: 'fixed' },
    { title: 'A number of days before or after Easter', value: 'easter_relative' },
    { title: 'A day of the week in a month', value: 'computed' },
  ];

  const COLORS = ['white', 'red', 'green', 'purple', 'rose', 'black'];

  const occurrence = computed({
    get: () => occurrenceOf(form.computation_rule),
    set: (value) => (form.computation_rule = withOccurrence(form.computation_rule, value)),
  });

  // The API clears what the other types use.
  watch(
    () => form.type,
    (type) => {
      if (type === 'computed') {
        form.computation_rule ??= withOccurrence(null, 'nth-1');
      }
    },
  );
</script>

<template>
  <dialog-modal max-width="700" show @close="emit('close')">
    <template #title>
      {{ isCustomising ? `${holiday.name} for your country` : title }}
    </template>

    <template #content>
      <form class="tw:grid tw:gap-4 tw:sm:grid-cols-2" @submit.prevent="submit">
        <TextInput
          v-model="form.name"
          class="tw:sm:col-span-2"
          :error="form.errors.name"
          label="Name*"
        />
        <v-textarea
          v-model="form.description"
          class="tw:sm:col-span-2"
          :error-messages="form.errors.description"
          label="Description for visitors"
        />
        <SelectInput
          v-model="form.type"
          class="tw:sm:col-span-2"
          :error="form.errors.type"
          :items="TYPES"
          label="When is it?*"
        />

        <template v-if="form.type === 'fixed'">
          <TextInput
            v-model.number="form.fixed_day"
            :error="form.errors.fixed_day"
            label="Day*"
            max="31"
            min="1"
            type="number"
          />
          <SelectInput
            v-model="form.fixed_month"
            :error="form.errors.fixed_month"
            :items="MONTHS"
            label="Month*"
          />
        </template>

        <TextInput
          v-if="form.type === 'easter_relative'"
          v-model.number="form.easter_offset_days"
          class="tw:sm:col-span-2"
          :error="form.errors.easter_offset_days"
          hint="Negative is before Easter: -46 is Ash Wednesday, and 49 is Pentecost."
          label="Days from Easter*"
          persistent-hint
          type="number"
        />

        <template v-if="form.type === 'computed' && form.computation_rule">
          <SelectInput
            v-model="occurrence"
            :error="form.errors.computation_rule"
            :items="OCCURRENCES"
            label="Which one?*"
          />
          <template v-if="occurrence !== 'special'">
            <SelectInput
              v-model="form.computation_rule.day"
              :error="form.errors['computation_rule.day']"
              :items="WEEKDAYS"
              label="Day of the week*"
            />
            <TextInput
              v-if="occurrence === 'on_or_after'"
              v-model.number="form.computation_rule.on_or_after"
              :error="form.errors['computation_rule.on_or_after']"
              label="On or after day*"
              max="31"
              min="1"
              type="number"
            />
            <SelectInput
              v-model="form.computation_rule.month"
              :error="form.errors['computation_rule.month']"
              :items="MONTHS"
              label="Month*"
            />
          </template>
        </template>

        <SelectInput
          v-model="form.liturgical_color"
          class="tw:sm:col-span-2"
          :error="form.errors.liturgical_color"
          :items="COLORS"
          label="Liturgical color"
        />

        <div class="tw:sm:col-span-2">
          <v-checkbox
            v-model="form.is_observed"
            color="primary"
            density="compact"
            hide-details
            label="Your country celebrates it"
          />
          <v-checkbox
            v-model="form.is_holy_day_of_obligation"
            color="primary"
            density="compact"
            hide-details
            label="Holy day of obligation"
          />
          <v-checkbox
            v-model="form.suppresses_regular_schedule"
            color="primary"
            density="compact"
            hide-details
            label="No regular activities on this day, only the ones entered for this holiday"
          />
          <v-checkbox
            v-model="form.closes_adoration_chapels"
            color="primary"
            density="compact"
            hide-details
            label="Adoration chapels are closed"
          />
          <v-checkbox
            v-if="isAdmin && 'is_shared' in form"
            v-model="form.is_shared"
            color="primary"
            density="compact"
            hide-details
            label="Share it with every country"
          />
        </div>
      </form>
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
      <PrimaryButton class="tw:ml-3" :loading="form.processing" @click="submit">
        {{ isEditing || isCustomising ? 'Save' : 'Add Holiday' }}
      </PrimaryButton>
    </template>
  </dialog-modal>
</template>
