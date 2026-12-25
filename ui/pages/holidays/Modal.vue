<script setup>
  import { watch } from 'vue';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';
  import useAuthStore from '@/stores/useAuthStore';

  const props = defineProps({
    holiday: { type: Object, default: null },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  // Universal holidays apply to every team, so only super admins manage them.
  const isAdmin = !!useAuthStore().user?.is_admin;

  const { form, isEditing, title, submit } = useRecordForm({
    url: '/api/v1/holidays',
    label: 'Holiday',
    record: props.holiday,
    fields: {
      name: '',
      slug: '',
      type: 'fixed',
      fixed_month: null,
      fixed_day: null,
      easter_offset_days: null,
      computation_rule: { nth: 1, day: 'sunday', month: 1, last: false },
      is_holy_day_of_obligation: false,
      is_universal: isAdmin,
      is_moveable: false,
      suppresses_regular_schedule: false,
      liturgical_color: 'white',
    },
    emit,
  });

  // The API clears the fields of the other types.
  const holidayTypes = [
    { title: 'Fixed Date', value: 'fixed' },
    { title: 'Easter Relative', value: 'easter_relative' },
    { title: 'Computed', value: 'computed' },
  ];

  const liturgicalColors = ['white', 'red', 'green', 'purple', 'rose', 'black'];

  const months = [
    { title: 'January', value: 1 },
    { title: 'February', value: 2 },
    { title: 'March', value: 3 },
    { title: 'April', value: 4 },
    { title: 'May', value: 5 },
    { title: 'June', value: 6 },
    { title: 'July', value: 7 },
    { title: 'August', value: 8 },
    { title: 'September', value: 9 },
    { title: 'October', value: 10 },
    { title: 'November', value: 11 },
    { title: 'December', value: 12 },
  ];

  const daysOfWeek = [
    { title: 'Sunday', value: 'sunday' },
    { title: 'Monday', value: 'monday' },
    { title: 'Tuesday', value: 'tuesday' },
    { title: 'Wednesday', value: 'wednesday' },
    { title: 'Thursday', value: 'thursday' },
    { title: 'Friday', value: 'friday' },
    { title: 'Saturday', value: 'saturday' },
  ];

  watch(
    () => form.name,
    (name) => {
      if (!isEditing) {
        form.slug = name
          .toLowerCase()
          .replace(/[^a-z0-9]+/g, '-')
          .replace(/(^-|-$)/g, '');
      }
    },
  );
</script>

<template>
  <dialog-modal max-width="700" show @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form>
        <div class="tw:grid tw:grid-cols-2 tw:gap-4">
          <div class="tw:col-span-2">
            <TextInput
              v-model="form.name"
              class="tw:block tw:w-full"
              :error="form.errors.name"
              label="Name*"
              placeholder="Christmas"
              required
            />
          </div>

          <div>
            <TextInput
              v-model="form.slug"
              class="tw:block tw:w-full"
              :error="form.errors.slug"
              label="Slug*"
              placeholder="christmas"
              required
            />
          </div>

          <div>
            <SelectInput
              v-model="form.type"
              class="tw:block tw:w-full"
              :error="form.errors.type"
              :items="holidayTypes"
              label="Type*"
              required
            />
          </div>

          <!-- Fixed Date Fields -->
          <template v-if="form.type === 'fixed'">
            <div>
              <SelectInput
                v-model="form.fixed_month"
                class="tw:block tw:w-full"
                :error="form.errors.fixed_month"
                :items="months"
                label="Month*"
                required
              />
            </div>
            <div>
              <TextInput
                v-model.number="form.fixed_day"
                class="tw:block tw:w-full"
                :error="form.errors.fixed_day"
                label="Day*"
                max="31"
                min="1"
                placeholder="25"
                required
                type="number"
              />
            </div>
          </template>

          <!-- Easter Relative Fields -->
          <template v-if="form.type === 'easter_relative'">
            <div class="tw:col-span-2">
              <TextInput
                v-model.number="form.easter_offset_days"
                class="tw:block tw:w-full"
                :error="form.errors.easter_offset_days"
                hint="Negative for before Easter (e.g., -46 for Ash Wednesday), positive for after (e.g., 49 for Pentecost)"
                label="Days from Easter*"
                persistent-hint
                placeholder="0"
                required
                type="number"
              />
            </div>
          </template>

          <!-- Computed Rule Fields -->
          <template v-if="form.type === 'computed'">
            <div class="tw:col-span-2">
              <v-checkbox
                v-model="form.computation_rule.last"
                color="primary"
                hide-details="auto"
                label="Last occurrence in month"
              ></v-checkbox>
            </div>
            <div v-if="!form.computation_rule.last">
              <TextInput
                v-model.number="form.computation_rule.nth"
                class="tw:block tw:w-full"
                hint="1st, 2nd, 3rd, 4th occurrence"
                label="Nth occurrence*"
                max="5"
                min="1"
                persistent-hint
                placeholder="4"
                required
                type="number"
              />
            </div>
            <div>
              <SelectInput
                v-model="form.computation_rule.day"
                class="tw:block tw:w-full"
                :items="daysOfWeek"
                label="Day of Week*"
                required
              />
            </div>
            <div>
              <SelectInput
                v-model="form.computation_rule.month"
                class="tw:block tw:w-full"
                :items="months"
                label="Month*"
                required
              />
            </div>
          </template>

          <div>
            <SelectInput
              v-model="form.liturgical_color"
              class="tw:block tw:w-full"
              :error="form.errors.liturgical_color"
              :items="liturgicalColors"
              label="Liturgical Color"
            />
          </div>

          <div class="tw:col-span-2 tw:flex tw:flex-wrap tw:gap-4">
            <v-checkbox
              v-model="form.is_holy_day_of_obligation"
              color="primary"
              hide-details="auto"
              label="Holy Day of Obligation"
            ></v-checkbox>
            <v-checkbox
              v-model="form.is_moveable"
              color="primary"
              hide-details="auto"
              label="Moveable Feast"
            ></v-checkbox>
            <v-checkbox
              v-model="form.is_universal"
              color="primary"
              :disabled="isEditing || !isAdmin"
              hide-details="auto"
              label="Universal (All Teams)"
            ></v-checkbox>
            <v-checkbox
              v-model="form.suppresses_regular_schedule"
              color="primary"
              hide-details="auto"
              label="Suppresses Regular Schedule"
            ></v-checkbox>
          </div>
        </div>
      </form>
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
      <PrimaryButton
        class="tw:ml-3 tw:capitalize"
        :disabled="form.processing"
        :loading="form.processing"
        @click="submit"
      >
        {{ isEditing ? 'Update Holiday' : 'Add Holiday' }}
      </PrimaryButton>
    </template>
  </dialog-modal>
</template>
