<script setup>
  import { computed } from 'vue';
  import { useRouter } from 'vue-router';
  import { useDisplay } from 'vuetify';
  import { useSeoMeta, useHead } from '@unhead/vue';
  import { mdiArrowRight, mdiHandHeart, mdiMagnify } from '@mdi/js';
  import { useActivitySearch } from '@/composables';
  import { ACTIVITY_TYPES, describeSearch, searchToQuery } from '@/utils/activitySearch';
  import dayjs from '@/utils/date';
  import AppUserLayout from '@/layouts/AppUserLayout.vue';
  import DateInput from '@/components/DateInput.vue';
  import ShareButton from '@/components/ShareButton.vue';
  import TimeInput from '@/components/TimeInput.vue';
  import ActivityResults from './ActivityResults.vue';
  import DayNotices from './DayNotices.vue';

  const title = 'Find Catholic Mass Times in Uganda | Mass, Confession & Adoration';
  const description =
    'Find Catholic Mass times, Confession schedules, and Adoration hours at parishes across Uganda. Search by location, time, or church name. Updated daily with accurate schedules from dioceses nationwide.';
  const keywords =
    'Catholic Mass Uganda, Mass times Kampala, find Mass near me Uganda, Catholic church Uganda, Confession times Uganda, Adoration Uganda, Sunday Mass Uganda, daily Mass Uganda, Catholic parishes Uganda, Holy Mass schedule, Kampala diocese, Jinja diocese, Gulu archdiocese, Mbarara archdiocese, Catholic sacraments Uganda';

  useSeoMeta({
    title: title,
    description: description,
    keywords: keywords,
    ogType: 'website',
    ogTitle: title,
    ogDescription: description,
    ogUrl: 'https://findmissa.com',
    ogSiteName: 'Find Missa',
    ogLocale: 'en_UG',
    twitterCard: 'summary_large_image',
    twitterTitle: title,
    twitterDescription: description,
    robots: 'index, follow',
    author: 'Watsina Technologies',
  });

  useHead({
    link: [{ rel: 'canonical', href: 'https://findmissa.com' }],
    script: [
      {
        type: 'application/ld+json',
        innerHTML: JSON.stringify({
          '@context': 'https://schema.org',
          '@type': 'WebApplication',
          name: 'Find Missa',
          description: description,
          url: 'https://findmissa.com',
          applicationCategory: 'ReligiousOrganization',
          operatingSystem: 'Any',
          browserRequirements: 'Requires JavaScript',
          offers: {
            '@type': 'Offer',
            price: '0',
            priceCurrency: 'USD',
          },
          creator: {
            '@type': 'Organization',
            name: 'Watsina Technologies',
            url: 'https://watsina.io',
          },
          provider: {
            '@type': 'Organization',
            name: 'Find Missa',
            url: 'https://findmissa.com',
          },
          potentialAction: {
            '@type': 'SearchAction',
            target: {
              '@type': 'EntryPoint',
              urlTemplate: 'https://findmissa.com?location={location}&type={type}',
            },
            'query-input': 'required name=location',
          },
        }),
      },
    ],
  });

  const { smAndDown } = useDisplay();
  const router = useRouter();

  const {
    filters,
    searched,
    activities,
    day,
    total,
    error,
    isLoading,
    search,
    searchDate,
    loadMore,
  } = useActivitySearch();

  const today = dayjs().format('YYYY-MM-DD');
  const lastDate = dayjs().add(1, 'year').format('YYYY-MM-DD');

  // The address of the page doesn't have a date until the first search.
  const shareUrl = computed(
    () =>
      window.location.origin +
      router.resolve({ name: 'home', query: searchToQuery(searched.value) }).href,
  );
</script>

<template>
  <AppUserLayout>
    <v-container>
      <v-row class="py-4">
        <v-col cols="12">
          <v-alert
            class="contribution-alert"
            color="info"
            :icon="mdiHandHeart"
            prominent
            variant="tonal"
          >
            <template #title>
              <span class="tw:font-bold">Help Us Grow This Directory!</span>
            </template>
            <p class="tw:mb-3">
              Know a parish schedule that's missing or outdated? Your contribution helps thousands
              of Catholics find Mass across Uganda.
            </p>
            <v-btn
              :append-icon="mdiArrowRight"
              :block="smAndDown"
              color="info"
              href="https://forms.gle/kGiX1A36dW3is1BJA"
              rel="noopener"
              :size="smAndDown ? 'small' : 'default'"
              target="_blank"
              variant="elevated"
            >
              Submit Church Schedule
            </v-btn>
          </v-alert>
        </v-col>
      </v-row>

      <form @submit.prevent="search">
        <v-row>
          <v-col class="tw:flex tw:justify-center" cols="12">
            <v-btn-toggle
              v-model="filters.type"
              color="primary"
              mandatory
              rounded
              @update:model-value="search"
            >
              <v-btn
                v-for="type in ACTIVITY_TYPES"
                :key="type.value"
                rounded="0"
                type="button"
                :value="type.value"
              >
                {{ type.title }}
              </v-btn>
            </v-btn-toggle>
          </v-col>
          <v-col cols="12" md="3">
            <DateInput
              label="Date"
              :max="lastDate"
              :min="today"
              :model-value="filters.date"
              variant="solo"
              @update:model-value="searchDate"
            />
          </v-col>
          <v-col cols="12" md="2">
            <TimeInput
              v-model="filters.start_time"
              label="From Time (24h)"
              variant="solo"
              @close="search"
            />
          </v-col>
          <v-col cols="12" md="3">
            <v-text-field
              v-model="filters.district"
              clearable
              label="District/Town"
              maxlength="100"
              variant="solo"
              @click:clear="search"
            />
          </v-col>
          <v-col class="tw:flex tw:items-center tw:gap-3" cols="12" md="4">
            <v-text-field
              v-model="filters.church_name"
              clearable
              label="Parish/Church Name"
              maxlength="100"
              variant="solo"
              @click:clear="search"
            />
            <v-btn color="primary" :prepend-icon="mdiMagnify" type="submit">Search</v-btn>
          </v-col>
        </v-row>
      </form>

      <DayNotices v-if="day" class="tw:mt-6" :day="day" />
      <ShareButton
        :description="describeSearch(searched)"
        title="Share these times"
        :url="shareUrl"
      />

      <v-alert v-if="error" color="error" :text="error" variant="tonal">
        <template #append>
          <v-btn variant="text" @click="loadMore">Try again</v-btn>
        </template>
      </v-alert>
      <ActivityResults
        v-if="!error || activities.length"
        :activities="activities"
        :is-loading="isLoading"
        :search="searched"
        :total="total"
        @load-more="loadMore"
      />
    </v-container>
  </AppUserLayout>
</template>
