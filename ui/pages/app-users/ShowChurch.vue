<script setup>
  import { computed, ref } from 'vue';
  import {
    mdiChurch,
    mdiCity,
    mdiDirections,
    mdiDomain,
    mdiEmailFast,
    mdiHomeCity,
    mdiOfficeBuildingMarker,
    mdiPhoneClassic,
    mdiTownHall,
    mdiWeb,
  } from '@mdi/js';
  import { http } from '@/plugins';
  import { errorMessage } from '@/utils/errorMessage';
  import { ACTIVITY_TYPES } from '@/utils/activitySearch';
  import AppUserLayout from '@/layouts/AppUserLayout';
  import EntityDetails from '@/components/EntityDetails.vue';
  import ShareButton from '@/components/ShareButton.vue';
  import SpecialDayChanges from './SpecialDayChanges.vue';
  import TimetableTable from './TimetableTable.vue';

  const props = defineProps({
    churchId: { type: [String, Number], required: true },
  });

  const CONTRIBUTE_URL = 'https://forms.gle/kGiX1A36dW3is1BJA';

  /** The church, with its usual times, what's coming up, special days and public holidays. */
  const page = ref(null);
  const isLoading = ref(true);
  const error = ref(null);

  const church = computed(() => page.value?.data);

  const fields = computed(() =>
    [
      { icon: mdiOfficeBuildingMarker, text: 'Sub-Parish', value: church.value.sub_parish },
      { icon: mdiHomeCity, text: 'Parish', value: church.value.parish },
      { icon: mdiDomain, text: 'Diocese', value: church.value.diocese },
      { icon: mdiCity, text: 'City/Town', value: church.value.city },
      { icon: mdiTownHall, text: 'District/State', value: church.value.district },
      { icon: mdiEmailFast, text: 'Contact Email', value: church.value.contact_email },
      { icon: mdiWeb, text: 'Website', value: church.value.website_url, is_link: true },
      { icon: mdiPhoneClassic, text: 'Contact Phone', value: church.value.contact_phone },
    ].filter(({ value }) => value),
  );

  // Without the query or anything else that the visitor's address has.
  const shareUrl = computed(
    () => `${window.location.origin}/church-details/${church.value.code_name}`,
  );
  const shareDescription = computed(() => {
    const place = church.value.city || church.value.district;

    return `Mass, Confession and Adoration times at ${church.value.name}${place ? `, ${place}` : ''}`;
  });

  const typeTitle = (type) => ACTIVITY_TYPES.find(({ value }) => value === type).title;

  http
    .get(`/api/v1/church-details/${props.churchId}`)
    .then(({ data }) => {
      page.value = data;
      document.title = data.title;
    })
    .catch((exception) => {
      error.value =
        exception.response?.status === 404
          ? 'We couldn’t find this church. Please check the address of the page.'
          : errorMessage(exception);
    })
    .finally(() => (isLoading.value = false));
</script>

<template>
  <AppUserLayout>
    <template #head>
      <span class="tw:flex tw:items-center tw:gap-2 tw:text-xl tw:font-bold">
        <v-icon :icon="mdiChurch" size="small" />
        Church Details
      </span>
    </template>

    <v-container>
      <v-skeleton-loader v-if="isLoading" type="card, article, article" />
      <v-alert v-else-if="error" color="error" :text="error" variant="tonal" />

      <article v-else class="tw:space-y-6">
        <EntityDetails :fields="fields" :title="church.name">
          <template #action>
            <div class="tw:flex tw:flex-wrap tw:gap-2">
              <ShareButton
                :description="shareDescription"
                title="Share this church"
                :url="shareUrl"
              />
              <v-btn
                v-if="church.google_maps_link"
                :append-icon="mdiDirections"
                color="primary"
                :href="church.google_maps_link"
                rel="noopener"
                target="_blank"
                variant="text"
              >
                Get Directions
              </v-btn>
            </div>
          </template>
        </EntityDetails>

        <v-card
          v-if="page.coming_up.length"
          subtitle="The usual times are different on these days."
          title="In the next two weeks"
        >
          <TimetableTable v-slot="{ day }" :days="page.coming_up">
            <SpecialDayChanges :changes="day.changes" />
          </TimetableTable>
        </v-card>

        <v-card
          v-for="{ type, days } in page.timetable"
          :key="type"
          :title="`${typeTitle(type)} times`"
        >
          <TimetableTable v-if="days.length" :days="days" />
          <v-card-text v-else>
            We don’t have {{ type }} times for this church yet. If you know them, please
            <a class="tw:text-primary tw:underline" :href="CONTRIBUTE_URL" target="_blank">
              send them to us</a
            >.
          </v-card-text>
        </v-card>

        <v-card
          v-if="page.special_days.length"
          subtitle="The usual times are different on these days."
          title="Holidays and special days"
        >
          <v-expansion-panels class="tw:mt-2" elevation="0" multiple>
            <v-expansion-panel v-for="day in page.special_days" :key="day.label">
              <v-expansion-panel-title>
                <div class="tw:grid tw:grow tw:gap-1 tw:sm:grid-cols-2">
                  <span class="tw:font-medium">{{ day.label }}</span>
                  <span class="tw:text-sm tw:text-gray-600">{{ day.date }}</span>
                </div>
              </v-expansion-panel-title>
              <v-expansion-panel-text>
                <SpecialDayChanges :changes="day.changes" />
              </v-expansion-panel-text>
            </v-expansion-panel>
          </v-expansion-panels>
        </v-card>

        <v-card v-if="page.public_holidays.length" title="Next public holidays">
          <v-card-text>
            <p v-for="holiday in page.public_holidays" :key="holiday.date">
              <strong>{{ holiday.name }}:</strong> {{ holiday.date }}
              <template v-if="holiday.is_tentative"> (date to be confirmed)</template>
            </p>
          </v-card-text>
        </v-card>
      </article>
    </v-container>
  </AppUserLayout>
</template>
