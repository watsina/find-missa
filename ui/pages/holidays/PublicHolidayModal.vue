<script setup>
  import DateInput from '@/components/DateInput.vue';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    holiday: { type: Object, default: null },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, isEditing, title, submit } = useRecordForm({
    url: '/api/v1/public-holidays',
    label: 'Public Holiday',
    record: props.holiday,
    fields: {
      date: null,
      name: '',
      is_tentative: false,
      is_cancelled: false,
      cancellation_reason: null,
    },
    emit,
  });
</script>

<template>
  <dialog-modal show @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form class="tw:grid tw:gap-4" @submit.prevent="submit">
        <TextInput v-model="form.name" :error="form.errors.name" label="Name*" />
        <DateInput v-model="form.date" :error="form.errors.date" label="Date*" variant="outlined" />
        <v-checkbox
          v-model="form.is_tentative"
          color="primary"
          hide-details
          label="The date isn't confirmed yet"
        />
        <template v-if="isEditing">
          <v-checkbox
            v-model="form.is_cancelled"
            color="primary"
            hide-details
            label="Cancelled this year, so it's an ordinary day"
          />
          <TextInput
            v-if="form.is_cancelled"
            v-model="form.cancellation_reason"
            :error="form.errors.cancellation_reason"
            label="Reason"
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
