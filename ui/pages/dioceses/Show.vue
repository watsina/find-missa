<script setup>
  import { ref, onMounted, computed } from 'vue';
  import { notify, http } from '@/plugins';
  import useAuthStore from '@/stores/useAuthStore';
  import ParishesTable from '@/pages/parishes/ParishesTable.vue';
  import AppLayout from '@/layouts/AppLayout';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import ImportModal from '@/components/ImportModal.vue';
  import DioceseModal from './DioceseModal.vue';
  import OverridesTable from '@/pages/schedules/OverridesTable.vue';
  import EntityDetails from '@/components/EntityDetails.vue';
  import { mdiCity, mdiEmailFast, mdiHomeCity, mdiPostageStamp, mdiWeb } from '@mdi/js';

  const isEditing = ref(false);

  const props = defineProps({
    dioceseId: { type: [String, Number], required: true },
  });

  const store = useAuthStore();

  const diocese = ref(null);
  const isFetching = ref(false);
  const isImporting = ref(false);

  onMounted(() => {
    fetchDioceseDetails();
  });
  const fields = computed(() => {
    const data = diocese.value;

    return [
      { icon: mdiHomeCity, text: 'Type', value: data?.type },
      { icon: mdiWeb, text: 'Website', value: data?.website_url, is_link: true },
      { icon: mdiEmailFast, text: 'Contact Email', value: data?.contact_email },
      { icon: mdiCity, text: 'Office Address', value: data?.office_address },
      { icon: mdiPostageStamp, text: 'Postal Address', value: data?.postal_address },
    ];
  });

  const fetchDioceseDetails = () => {
    if (!props.dioceseId) return;
    isFetching.value = true;
    http
      .get(`/api/v1/dioceses/${props.dioceseId}`)
      .then(({ data }) => {
        diocese.value = data?.data;
      })
      .catch(() => notify.error('Something went wrong fetching the diocese details.'))
      .finally(() => (isFetching.value = false));
  };
</script>

<template>
  <app-layout>
    <template #head>
      <h2>Diocese Details</h2>
    </template>
    <v-container>
      <v-skeleton-loader v-if="isFetching" type="card"></v-skeleton-loader>
      <v-card v-else-if="!diocese">
        <v-card-title> No diocese found</v-card-title>
      </v-card>
      <v-row v-else class="tw:py-4">
        <DioceseModal
          v-if="isEditing"
          :diocese="diocese"
          @close="isEditing = false"
          @updated="diocese = { ...diocese, ...$event }"
        />

        <ImportModal
          v-if="isImporting"
          :diocese="diocese"
          @close="isImporting = false"
          @imported="fetchDioceseDetails"
        />

        <v-col cols="12">
          <EntityDetails :fields="fields" :title="diocese?.name">
            <template #action>
              <PrimaryButton
                v-if="store.hasPermission('data.import')"
                class="tw:mr-2"
                @click="isImporting = true"
              >
                Import
              </PrimaryButton>
              <PrimaryButton variant="outlined" @click="isEditing = true">
                Update Diocese
              </PrimaryButton>
            </template>
          </EntityDetails>
        </v-col>
        <v-col cols="12">
          <parishes-table
            :diocese="diocese"
            :is-fetching="isFetching"
            :parishes="diocese?.parishes || []"
          />
        </v-col>
        <v-col v-if="store.hasPermission('schedules.read')" cols="12">
          <OverridesTable :scope-id="diocese.id" scope-type="diocese" />
        </v-col>
      </v-row>
    </v-container>
  </app-layout>
</template>
