<script setup>
  import { computed, ref } from 'vue';
  import { mdiCity, mdiEmailFast, mdiMap, mdiPostageStamp, mdiWeb } from '@mdi/js';
  import { useRecord } from '@/composables';
  import AppLayout from '@/layouts/AppLayout.vue';
  import EntityDetails from '@/components/EntityDetails.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import ImportModal from '@/components/ImportModal.vue';
  import SpecialDaysTable from '@/pages/schedules/SpecialDaysTable.vue';
  import ParishesTable from '@/pages/parishes/ParishesTable.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import DioceseModal from './DioceseModal.vue';

  const props = defineProps({
    dioceseId: { type: [String, Number], required: true },
  });

  const authStore = useAuthStore();
  const { record, isLoading, isEditing, load, update } = useRecord(
    `/api/v1/dioceses/${props.dioceseId}`,
  );
  const isImporting = ref(false);

  const fields = computed(() => [
    { icon: mdiMap, text: 'Type', value: record.value.type },
    { icon: mdiWeb, text: 'Website', value: record.value.website_url, is_link: true },
    { icon: mdiEmailFast, text: 'Contact Email', value: record.value.contact_email },
    { icon: mdiCity, text: 'Office Address', value: record.value.office_address },
    { icon: mdiPostageStamp, text: 'Postal Address', value: record.value.postal_address },
  ]);
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Diocese</h2>
    </template>

    <v-container>
      <v-skeleton-loader v-if="isLoading" type="card, table" />
      <v-empty-state v-else-if="!record" title="Diocese not found" />

      <div v-else class="tw:space-y-6 tw:py-4">
        <DioceseModal
          v-if="isEditing"
          :diocese="record"
          @close="isEditing = false"
          @updated="update"
        />
        <ImportModal
          v-if="isImporting"
          :diocese="record"
          @close="isImporting = false"
          @imported="load"
        />

        <EntityDetails :fields="fields" :title="record.name">
          <template #action>
            <PrimaryButton
              v-if="authStore.hasPermission('data.import')"
              class="tw:mr-2"
              @click="isImporting = true"
            >
              Import
            </PrimaryButton>
            <PrimaryButton
              v-if="authStore.hasPermission('dioceses.write')"
              variant="outlined"
              @click="isEditing = true"
            >
              Edit Diocese
            </PrimaryButton>
          </template>
        </EntityDetails>

        <ParishesTable
          v-if="record.parishes"
          v-model:parishes="record.parishes"
          :diocese="record"
        />
        <SpecialDaysTable
          v-if="authStore.hasPermission('schedules.read')"
          :scope-id="record.id"
          scope-type="diocese"
        />
      </div>
    </v-container>
  </AppLayout>
</template>
