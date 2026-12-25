<script setup>
  import { notify, useForm } from '@/plugins';
  import FormModal from '@/components/FormModal.vue';
  import FileInput from '@/components/FileInput.vue';

  const props = defineProps({
    /** Limits the import to one diocese. */
    diocese: { type: Object, default: null },
  });

  const emit = defineEmits(['imported', 'close']);

  const TYPES = [
    { value: 'churches', title: 'Churches and parishes' },
    { value: 'schedules', title: 'Schedules of churches' },
  ];

  const form = useForm({ type: 'churches', file: null, diocese_id: props.diocese?.id ?? '' });

  const submit = () =>
    form.post(`/api/v1/imports/${form.type}`, {
      headers: { 'Content-Type': 'multipart/form-data' },
      onSuccess: ({ added, updated, existing }) => {
        notify.success(`${added} added, ${updated} updated, and ${existing} didn't change.`);
        emit('imported');
        emit('close');
      },
      // Problems in the file are listed below it.
      onError: (errors, error) => errors?.file || notify.errorFromResponse(error),
    });
</script>

<template>
  <FormModal
    button="Import"
    :can-save="!!form.file"
    :is-saving="form.processing"
    max-width="700"
    :title="`Import ${diocese ? `into ${diocese.name}` : 'data'}`"
    @close="emit('close')"
    @submit="submit"
  >
    <v-radio-group
      v-model="form.type"
      color="primary"
      hide-details
      @update:model-value="form.clearErrors()"
    >
      <v-radio v-for="{ value, title } in TYPES" :key="value" :label="title" :value="value" />
    </v-radio-group>

    <p class="tw:text-sm tw:text-gray-600">
      Start with
      <a
        class="tw:text-indigo-700 tw:underline"
        download
        :href="`/api/v1/import-templates/${form.type}`"
        >this example file</a
      >.
      {{
        form.type === 'schedules'
          ? 'The churches must exist already. For a schedule that exists, only the end time is updated.'
          : 'Dioceses, parishes and sub-parishes are added if they are new. Churches that exist already stay as they are.'
      }}
    </p>

    <FileInput
      v-model="form.file"
      accept=".csv,.xls,.xlsx"
      label="CSV or Excel file*"
      @update:model-value="form.clearErrors()"
    />

    <v-alert v-if="form.errors.file" title="Nothing was imported" type="error" variant="tonal">
      <ul class="tw:max-h-60 tw:overflow-y-auto tw:text-sm">
        <li v-for="error in form.errors.file" :key="error">{{ error }}</li>
      </ul>
    </v-alert>
  </FormModal>
</template>
