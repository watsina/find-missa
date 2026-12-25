<script setup>
  import { ref } from 'vue';
  import { mdiDatabaseExportOutline, mdiDatabaseImportOutline } from '@mdi/js';
  import { notify, useForm } from '@/plugins';
  import { downloadFile } from '@/utils/downloadFile';
  import useAuthStore from '@/stores/useAuthStore';
  import FileInput from '@/components/FileInput.vue';
  import FormModal from '@/components/FormModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SectionTitle from '@/components/SectionTitle.vue';
  import TextInput from '@/components/TextInput.vue';

  defineProps({
    team: { type: Object, required: true },
  });

  const authStore = useAuthStore();
  const form = useForm({ file: null, code: '' });
  const isConfirming = ref(false);
  const isDownloading = ref(false);
  let hasBackup = false;

  function open() {
    form.reset('code');
    form.clearErrors();
    hasBackup = false;
    isConfirming.value = true;
  }

  async function replace() {
    // The API emails the current data too, but a copy on this computer is there
    // even when that email gets lost. One is enough when the code was wrong.
    if (!hasBackup) {
      isDownloading.value = true;

      try {
        await downloadFile('/api/v1/country-data');
        hasBackup = true;
      } catch (error) {
        return notify.errorFromResponse(error);
      } finally {
        isDownloading.value = false;
      }
    }

    form.post('/api/v1/country-data', {
      headers: { 'Content-Type': 'multipart/form-data' },
      onSuccess: ({ imported }) => {
        isConfirming.value = false;
        form.reset();
        notify.success(
          `The data was replaced: ${imported.churches} churches and ${imported.schedules} schedules. We emailed you the old data.`,
        );
      },
      onError: (errors, error) => {
        // The file is chosen on the page, so its message is there.
        if (errors.file) {
          isConfirming.value = false;
        } else if (!errors.code) {
          notify.errorFromResponse(error);
        }
      },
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

      <div class="tw:space-y-4">
        <h4 class="tw:font-medium tw:text-gray-900">Replace all data</h4>
        <p v-if="!authStore.user.two_factor_enabled" class="tw:text-sm tw:text-gray-500">
          This deletes the current data, so you need two-factor authentication for it.
          <router-link class="tw:underline" :to="{ name: 'user.profile' }">
            Turn it on in your profile
          </router-link>
        </p>
        <template v-else>
          <FileInput
            v-model="form.file"
            accept=".json"
            :error="form.errors.file"
            label="File from “Download all data”"
          />
          <PrimaryButton
            color="warning"
            :disabled="!form.file"
            :prepend-icon="mdiDatabaseImportOutline"
            @click="open"
          >
            Replace
          </PrimaryButton>
        </template>
      </div>
    </div>

    <FormModal
      v-if="isConfirming"
      button="Replace"
      :is-saving="isDownloading || form.processing"
      title="Replace all data?"
      @close="isConfirming = false"
      @submit="replace"
    >
      <p>
        This deletes all dioceses, parishes, churches, priests, holidays and schedules of
        {{ team.name }}, and replaces them with the ones in the file.
      </p>
      <p>
        Before that, the current data is downloaded to this computer and emailed to
        {{ authStore.user.email }}. To go back, replace the data with that file.
      </p>
      <TextInput
        v-model="form.code"
        autocomplete="one-time-code"
        autofocus
        :error="form.errors.code"
        inputmode="numeric"
        label="Code from your authenticator app"
      />
    </FormModal>
  </div>
</template>
