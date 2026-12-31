<script setup>
  import { computed, ref, watch } from 'vue';
  import { useRoute, useRouter } from 'vue-router';
  import { mdiChevronLeft, mdiChevronRight } from '@mdi/js';
  import dayjs from 'dayjs';
  import { http } from '@/plugins';
  import { errorMessage } from '@/utils/errorMessage';
  import AppUserLayout from '@/layouts/AppUserLayout.vue';
  import DateInput from '@/components/DateInput.vue';
  import ShareButton from '@/components/ShareButton.vue';
  import WhatsAppButton from '@/components/WhatsAppButton.vue';

  const DATE_FORMAT = 'YYYY-MM-DD';

  // The API has 30 days before and after its own today, which can be another day than the visitor's.
  const DAYS_AROUND_TODAY = 29;

  const route = useRoute();
  const router = useRouter();

  const today = dayjs().format(DATE_FORMAT);
  const firstDate = dayjs().subtract(DAYS_AROUND_TODAY, 'day').format(DATE_FORMAT);
  const lastDate = dayjs().add(DAYS_AROUND_TODAY, 'day').format(DATE_FORMAT);

  /** The address of the page holds the date, so that shared links and the Back button work. */
  const date = computed(() => {
    const chosen = dayjs(route.query.date);

    return chosen.isValid() ? chosen.format(DATE_FORMAT) : today;
  });
  const dateTitle = computed(() => dayjs(date.value).format('dddd D MMMM YYYY'));

  const day = ref(null);
  const error = ref(null);

  const addressOf = (date) => ({ name: 'word-of-the-day', query: date === today ? {} : { date } });
  const show = (date) => router.push(addressOf(date ?? today));
  const move = (days) => show(dayjs(date.value).add(days, 'day').format(DATE_FORMAT));

  // Today's address has no date, but a shared link must keep showing the same day.
  const shareUrl = computed(
    () =>
      window.location.origin +
      router.resolve({ name: 'word-of-the-day', query: { date: date.value } }).href,
  );

  let request = null;

  async function load() {
    // Cancel the previous request, so that a slow response can't replace a newer day.
    request?.abort();
    request = new AbortController();

    const { signal } = request;

    day.value = null;
    error.value = null;

    try {
      const { data } = await http.get('/api/v1/readings', { params: { date: date.value }, signal });
      day.value = data.data;
    } catch (exception) {
      if (!signal.aborted) {
        error.value = errorMessage(exception);
      }
    }
  }

  watch(date, load, { immediate: true });
</script>

<template>
  <AppUserLayout>
    <v-container class="tw:max-w-3xl! tw:self-start">
      <h1 class="tw:py-4 tw:text-center tw:text-2xl tw:font-semibold">Mass readings of the day</h1>

      <div class="tw:mb-6 tw:flex tw:items-center tw:justify-center tw:gap-2">
        <v-btn
          aria-label="Previous day"
          :disabled="date <= firstDate"
          :icon="mdiChevronLeft"
          variant="text"
          @click="move(-1)"
        />
        <DateInput
          class="tw:max-w-60"
          label="Date"
          :max="lastDate"
          :min="firstDate"
          :model-value="date"
          variant="solo"
          @update:model-value="show"
        />
        <v-btn
          aria-label="Next day"
          :disabled="date >= lastDate"
          :icon="mdiChevronRight"
          variant="text"
          @click="move(1)"
        />
      </div>

      <v-alert v-if="error" color="error" :text="error" variant="tonal">
        <template #append>
          <v-btn v-if="date < firstDate || date > lastDate" variant="text" @click="show(today)">
            Show today
          </v-btn>
          <v-btn v-else variant="text" @click="load">Try again</v-btn>
        </template>
      </v-alert>

      <v-skeleton-loader v-else-if="!day" type="heading, article, article, article" />

      <article v-else class="tw:space-y-4">
        <header class="tw:text-center">
          <p class="tw:text-gray-600">{{ dateTitle }}</p>
          <h2 class="tw:text-xl tw:font-semibold">{{ day.name }}</h2>
        </header>

        <v-card v-for="reading in day.readings" :key="reading.title">
          <v-card-text class="tw:text-base! tw:leading-relaxed!">
            <h3 class="tw:text-lg tw:font-semibold">{{ reading.title }}</h3>
            <p class="tw:mb-3 tw:text-gray-600">{{ reading.reference }}</p>
            <!-- The feed puts each verse on a line of its own. -->
            <p class="tw:whitespace-pre-line">{{ reading.text }}</p>
          </v-card-text>
        </v-card>

        <v-card v-if="day.reflection">
          <v-card-text class="tw:text-base! tw:leading-relaxed!">
            <h3 class="tw:text-lg tw:font-semibold">Reflection</h3>
            <p class="tw:mb-3 tw:text-gray-600">{{ day.reflection.title }}</p>
            <p class="tw:whitespace-pre-line">{{ day.reflection.text }}</p>
            <p class="tw:mt-4 tw:font-semibold">{{ day.reflection.author }}</p>
            <p class="tw:text-sm tw:text-gray-600">{{ day.reflection.source }}</p>
          </v-card-text>
        </v-card>

        <p class="tw:text-center tw:text-sm tw:text-gray-600">
          Texts from
          <a class="tw:underline" href="https://dailygospel.org" rel="noopener" target="_blank"
            >Evangelizo.org</a
          >. Readings copyright © Confraternity of Christian Doctrine, USCCB.
        </p>
      </article>

      <div class="tw:mt-4 tw:flex tw:flex-wrap tw:justify-center tw:gap-3">
        <ShareButton
          v-if="day"
          :description="`Mass readings for ${dateTitle}`"
          title="Share these readings"
          :url="shareUrl"
        />
        <WhatsAppButton />
      </div>
    </v-container>
  </AppUserLayout>
</template>
