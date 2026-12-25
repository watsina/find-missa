<script setup>
  import { mdiDatabaseExportOutline, mdiDatabaseImportOutline } from '@mdi/js';
  import { notify, useForm } from '@/plugins';
  import FileInput from '@/components/FileInput.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SectionTitle from '@/components/SectionTitle.vue';

  const props = defineProps({
    team: { type: Object, required: true },
  });

  const form = useForm({ file: null });

  async function submit() {
    const isConfirmed = await notify.confirm(
      `This deletes all dioceses, parishes, churches, priests, holidays and schedules of ${props.team.name}, and replaces them with the ones in the file. You can't undo this, so download the current data first.`,
      { title: `Replace the data of ${props.team.name}?`, button: 'Replace' },
    );

    if (!isConfirmed) {
      return;
    }

    form.post('/api/v1/country-data', {
      headers: { 'Content-Type': 'multipart/form-data' },
      onSuccess: ({ imported }) => {
        form.reset();
        notify.success(
          `The data was replaced: ${imported.churches} churches and ${imported.schedules} schedules.`,
        );
      },
      onError: (errors, error) => errors?.file || notify.errorFromResponse(error),
    });
  }
</script>

<template>
  <div class="tw:md:grid tw:md:grid-cols-3 tw:md:gap-6">
    <SectionTitle>
      <template #title>Data Management</template>
      <template #description>
        Copy all data of this team to another installation. Users and roles aren't included.
      </template>
    </SectionTitle>

    <div
      class="tw:mt-5 tw:space-y-6 tw:bg-white tw:p-6 tw:shadow tw:sm:rounded-md tw:md:col-span-2 tw:md:mt-0"
    >
      <div class="tw:flex tw:items-start tw:justify-between tw:gap-4">
        <div>
          <h4 class="tw:font-medium tw:text-gray-900">Download all data</h4>
          <p class="tw:mt-1 tw:text-sm tw:text-gray-500">
            Dioceses, parishes, churches, priests, holidays and schedules, in one JSON file.
          </p>
        </div>
        <v-btn
          color="primary"
          download
          href="/api/v1/country-data"
          :prepend-icon="mdiDatabaseExportOutline"
        >
          Download
        </v-btn>
      </div>

      <v-divider />

      <form class="tw:space-y-4" @submit.prevent="submit">
        <h4 class="tw:font-medium tw:text-gray-900">Replace all data</h4>
        <FileInput
          v-model="form.file"
          accept=".json"
          :error="form.errors.file"
          label="File from “Download all data”"
        />
        <PrimaryButton
          color="warning"
          :disabled="!form.file"
          :loading="form.processing"
          :prepend-icon="mdiDatabaseImportOutline"
          type="submit"
        >
          Replace
        </PrimaryButton>
      </form>
    </div>
  </div>
</template>
