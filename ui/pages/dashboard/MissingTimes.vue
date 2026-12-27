<script setup>
  import dayjs from 'dayjs';

  defineProps({
    /** The coming holidays, each with the churches that have no times for it. */
    holidays: { type: Array, required: true },
  });

  const count = ({ length }) => `${length} ${length === 1 ? 'church' : 'churches'}`;
</script>

<template>
  <v-card
    subtitle="These churches have no Mass times yet for the holidays of the next three months."
    title="Missing times"
  >
    <v-expansion-panels class="tw:mt-2" elevation="0">
      <v-expansion-panel v-for="holiday in holidays" :key="holiday.date + holiday.name">
        <v-expansion-panel-title>
          <div class="tw:grid tw:grow tw:gap-1 tw:sm:grid-cols-3">
            <span class="tw:font-medium">{{ holiday.name }}</span>
            <span>{{ dayjs(holiday.date).format('dddd D MMMM YYYY') }}</span>
            <span>{{ count(holiday.churches) }}</span>
          </div>
        </v-expansion-panel-title>
        <v-expansion-panel-text>
          <p class="tw:mb-3">
            <template v-if="holiday.hides_usual_times">
              Visitors see no Mass times for these churches on this day. Add a special day for the
              feast.
            </template>
            <template v-else>
              Visitors see the usual times, which may be wrong. Add a special day for public
              holidays, which then counts for all of them.
            </template>
          </p>
          <ul class="tw:grid tw:gap-2 tw:sm:grid-cols-2">
            <li v-for="church in holiday.churches" :key="church.id">
              <router-link
                class="tw:text-indigo-600"
                :to="{ name: 'churches.show', params: { churchId: church.id } }"
              >
                {{ church.name }}
              </router-link>
              <span class="tw:ml-2 tw:text-sm tw:text-gray-600">{{ church.city }}</span>
            </li>
          </ul>
        </v-expansion-panel-text>
      </v-expansion-panel>
    </v-expansion-panels>
  </v-card>
</template>
