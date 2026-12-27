<script setup>
  import { computed } from 'vue';
  import {
    mdiCity,
    mdiEmailFast,
    mdiHomeCity,
    mdiMapMarker,
    mdiPhoneClassic,
    mdiTownHall,
    mdiWeb,
  } from '@mdi/js';
  import { useRecord } from '@/composables';
  import AppLayout from '@/layouts/AppLayout.vue';
  import EntityDetails from '@/components/EntityDetails.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SpecialDaysTable from '@/pages/schedules/SpecialDaysTable.vue';
  import SchedulesTable from '@/pages/schedules/SchedulesTable.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import ChurchModal from './ChurchModal.vue';

  const props = defineProps({
    churchId: { type: [String, Number], required: true },
  });

  const authStore = useAuthStore();
  const { record, isLoading, isEditing, update } = useRecord(`/api/v1/churches/${props.churchId}`);

  const fields = computed(() => [
    { icon: mdiHomeCity, text: 'Parish', value: record.value.parish?.name },
    { icon: mdiCity, text: 'City/Town', value: record.value.city },
    { icon: mdiTownHall, text: 'District/State', value: record.value.district },
    { icon: mdiMapMarker, text: 'Coordinates', value: record.value.coordinates },
    { icon: mdiMapMarker, text: 'Directions', value: record.value.google_maps_link, is_link: true },
    { icon: mdiEmailFast, text: 'Contact Email', value: record.value.contact_email },
    { icon: mdiWeb, text: 'Website', value: record.value.website_url, is_link: true },
    { icon: mdiPhoneClassic, text: 'Contact Phone', value: record.value.contact_phone },
  ]);
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>Church</h2>
    </template>

    <v-container>
      <v-skeleton-loader v-if="isLoading" type="card, table" />
      <v-empty-state v-else-if="!record" title="Church not found" />

      <div v-else class="tw:space-y-6 tw:py-4">
        <ChurchModal
          v-if="isEditing"
          :church="record"
          :parish="record.parish"
          :parish-type="record.parishable_type === 'subParish' ? 'sub-parish' : 'parish'"
          @close="isEditing = false"
          @updated="update"
        />

        <EntityDetails :fields="fields" :title="record.name">
          <template #action>
            <PrimaryButton
              v-if="record.parish && authStore.hasPermission('churches.write')"
              variant="outlined"
              @click="isEditing = true"
            >
              Edit Church
            </PrimaryButton>
          </template>
        </EntityDetails>

        <template v-if="authStore.hasPermission('schedules.read')">
          <SchedulesTable :church-id="record.id" />
          <SpecialDaysTable :scope-id="record.id" scope-type="church" />
        </template>
      </div>
    </v-container>
  </AppLayout>
</template>
