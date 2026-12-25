<script setup>
  import { computed } from 'vue';
  import {
    mdiCity,
    mdiEmailFast,
    mdiMap,
    mdiOfficeBuildingMarker,
    mdiTownHall,
    mdiWeb,
  } from '@mdi/js';
  import { useRecord } from '@/composables';
  import AppLayout from '@/layouts/AppLayout.vue';
  import EntityDetails from '@/components/EntityDetails.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import ChurchesTable from '@/pages/churches/ChurchesTable.vue';
  import PriestsTable from '@/pages/priests/PriestsTable.vue';
  import SubParishesTable from '@/pages/sub-parishes/SubParishesTable.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import ParishModal from './ParishModal.vue';

  const props = defineProps({
    parishId: { type: [String, Number], required: true },
  });

  const authStore = useAuthStore();
  const { record, isLoading, isEditing, update } = useRecord(`/api/v1/parishes/${props.parishId}`);

  const fields = computed(() => [
    { icon: mdiMap, text: 'Diocese', value: record.value.diocese?.name },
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
      <h2>Parish</h2>
    </template>

    <v-container>
      <v-skeleton-loader v-if="isLoading" type="card, table" />
      <v-empty-state v-else-if="!record" title="Parish not found" />

      <div v-else class="tw:space-y-6 tw:py-4">
        <ParishModal
          v-if="isEditing"
          :diocese="record.diocese"
          :parish="record"
          @close="isEditing = false"
          @updated="update"
        />

        <EntityDetails :fields="fields" :title="record.name">
          <template #action>
            <PrimaryButton
              v-if="authStore.hasPermission('parishes.write')"
              variant="outlined"
              @click="isEditing = true"
            >
              Edit Parish
            </PrimaryButton>
          </template>
        </EntityDetails>

        <!-- The API leaves out the lists that the user has no access to. -->
        <ChurchesTable
          v-if="record.churches"
          v-model:churches="record.churches"
          :parish="record"
          parish-type="parish"
        />
        <SubParishesTable
          v-if="record.sub_parishes"
          v-model:sub-parishes="record.sub_parishes"
          :parish="record"
        />
        <PriestsTable v-if="record.priests" v-model:priests="record.priests" :parish="record" />
      </div>
    </v-container>
  </AppLayout>
</template>
