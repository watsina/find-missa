<script setup>
  import { computed, ref } from 'vue';
  import { useHead, useSeoMeta } from '@unhead/vue';
  import {
    mdiCalendarAlert,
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
  import { ACTIVITY_TYPES } from '@/utils/activitySearch';
  import AppUserLayout from '@/layouts/AppUserLayout';
  import EntityDetails from '@/components/EntityDetails.vue';
  import TimetableTable from './TimetableTable.vue';

  const props = defineProps({
    churchId: { type: [String, Number], required: true },
  });

  const CONTRIBUTE_URL = 'https://forms.gle/kGiX1A36dW3is1BJA';

  /** The church, with its timetable, special dates, changes and public holidays. */
  const page = ref(null);
  const isLoading = ref(true);
  const error = ref(null);

  const church = computed(() => page.value?.data);

  // SEO: Dynamic page title
  const pageTitle = computed(() => {
    if (!church.value) return 'Church Details | Find Missa';
    const name = church.value.name;
    const city = church.value.city || church.value.district || '';
    return `${name}${city ? ` - ${city}` : ''} | Mass Times, Confession & Adoration Schedule`;
  });

  // SEO: Dynamic meta description
  const pageDescription = computed(() => {
    if (!church.value) {
      return 'Find Catholic Mass times, Confession schedule and Adoration hours at churches in Uganda.';
    }
    const name = church.value.name;
    const city = church.value.city || '';
    const district = church.value.district || '';
    const location = [city, district].filter(Boolean).join(', ');

    return `Mass times, Confession schedule and Adoration hours at ${name}${location ? ` in ${location}` : ''}, Uganda. Find weekly schedules, special liturgical seasons and more.`;
  });

  // SEO: Structured keywords
  const pageKeywords = computed(() => {
    if (!church.value) return 'Catholic Mass, Confession, Adoration, Uganda';
    const name = church.value.name;
    const city = church.value.city || '';
    const district = church.value.district || '';
    return `${name}, Mass times, Confession schedule, Adoration hours, Catholic church${city ? `, ${city}` : ''}${district ? `, ${district}` : ''}, Uganda`;
  });

  // SEO meta tags
  useSeoMeta({
    title: () => pageTitle.value,
    description: () => pageDescription.value,
    keywords: () => pageKeywords.value,
    ogTitle: () => pageTitle.value,
    ogDescription: () => pageDescription.value,
    ogType: 'website',
    ogUrl: () => `https://findmissa.com/church-details/${props.churchId}`,
    ogSiteName: 'Find Missa',
    twitterCard: 'summary',
    twitterTitle: () => pageTitle.value,
    twitterDescription: () => pageDescription.value,
  });

  // SEO: Additional head elements
  useHead({
    htmlAttrs: { lang: 'en' },
    link: [{ rel: 'canonical', href: `https://findmissa.com/church-details/${props.churchId}` }],
  });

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

  const typeTitle = (type) => ACTIVITY_TYPES.find(({ value }) => value === type).title;

  http
    .get(`/api/v1/church-details/${props.churchId}`)
    .then(({ data }) => (page.value = data))
    .catch((exception) => {
      error.value =
        exception.response?.status === 404
          ? 'We couldn’t find this church. Please check the address of the page.'
          : http.getErrorMessageFromResponse(exception);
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
          </template>
        </EntityDetails>

        <v-alert
          v-if="page.changes.length"
          color="warning"
          :icon="mdiCalendarAlert"
          title="Changes to the usual times"
          variant="tonal"
        >
          <p v-for="change in page.changes" :key="`${change.days} ${change.change}`">
            <strong>{{ change.days }}:</strong> {{ change.change }}
            <template v-if="change.reason"> ({{ change.reason }})</template>
          </p>
        </v-alert>

        <v-card v-if="page.special_dates.length" title="Coming up">
          <TimetableTable :days="page.special_dates" show-descriptions />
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
