<script setup>
  import { computed } from 'vue';
  import {
    mdiCity,
    mdiEmailFast,
    mdiHomeCity,
    mdiOfficeBuildingMarker,
    mdiTownHall,
    mdiWeb,
  } from '@mdi/js';
  import { useRecord } from '@/composables';
  import AppLayout from '@/layouts/AppLayout.vue';
  import EntityDetails from '@/components/EntityDetails.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import ChurchesTable from '@/pages/churches/ChurchesTable.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import SubParishModal from './SubParishModal.vue';

  const props = defineProps({
    subParishId: { type: [String, Number], required: true },
  });

  const authStore = useAuthStore();
  const { record, isLoading, isEditing, update } = useRecord(
    `/api/v1/sub-parishes/${props.subParishId}`,
  );

  const fields = computed(() => [
    { icon: mdiHomeCity, text: 'Parish', value: record.value.parish?.name },
    { icon: mdiCity, text: 'City/Town', value: record.value.city },
    { icon: mdiTownHall, text: 'District/State', value: record.value.district },
    { icon: mdiWeb, text: 'Website', value: record.value.website_url, is_link: true },
    { icon: mdiEmailFast, text: 'Contact Email', value: record.value.contact_email },
    { icon: mdiOfficeBuildingMarker, text: 'Office Address', value: record.value.office_address },
  ]);
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Sub-parish</h2>
    </template>

    <v-container>
      <v-skeleton-loader v-if="isLoading" type="card, table" />
      <v-empty-state v-else-if="!record" title="Sub-parish not found" />

      <div v-else class="tw:space-y-6 tw:py-4">
        <SubParishModal
          v-if="isEditing"
          :parish="record.parish"
          :sub-parish="record"
          @close="isEditing = false"
          @updated="update"
        />

        <EntityDetails :fields="fields" :title="record.name">
          <template #action>
            <PrimaryButton
              v-if="authStore.hasPermission('sub-parishes.write')"
              variant="outlined"
              @click="isEditing = true"
            >
              Edit Sub-parish
            </PrimaryButton>
          </template>
        </EntityDetails>

        <ChurchesTable
          v-if="record.churches"
          v-model:churches="record.churches"
          :parish="record"
          parish-type="sub-parish"
        />
      </div>
    </v-container>
  </AppLayout>
</template>
