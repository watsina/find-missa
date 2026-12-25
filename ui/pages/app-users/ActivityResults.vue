<script setup>
  import { computed } from 'vue';
  import dayjs from '@/utils/date';

  const props = defineProps({
    search: { type: Object, required: true },
    activities: { type: Array, required: true },
    total: { type: Number, required: true },
    isLoading: { type: Boolean, default: false },
  });

  defineEmits(['load-more']);

  const date = computed(() =>
    dayjs(props.search.date).isSame(dayjs(), 'day')
      ? 'Today'
      : dayjs(props.search.date).format('dddd D MMMM YYYY'),
  );

  const place = ({ district, city }) => [city, district].filter(Boolean).join(', ');
</script>

<template>
  <v-sheet>
    <v-divider />
    <div class="tw:flex tw:justify-between tw:p-4 tw:font-medium" role="status">
      <span>{{ date }}</span>
      <span v-if="activities.length || !isLoading">Results: {{ total }}</span>
    </div>
    <v-divider />

    <v-skeleton-loader v-if="isLoading && !activities.length" type="list-item-two-line@4" />

    <p v-else-if="!activities.length" class="tw:p-12 tw:text-center tw:text-lg">
      No {{ search.type }} times found from {{ search.start_time }}. Try an earlier time, another
      day{{ search.district || search.church_name ? ', or another place or church' : '' }}.
    </p>

    <v-timeline v-else class="tw:md:ml-4" density="comfortable" side="end">
      <v-timeline-item
        v-for="(activity, index) in activities"
        :key="index"
        dot-color="primary"
        size="small"
      >
        <div class="tw:flex">
          <strong class="tw:me-4 tw:whitespace-nowrap">
            {{ activity.start_time }}{{ activity.end_time ? ` - ${activity.end_time}` : '' }}
          </strong>
          <div>
            <strong>{{ activity.description }}</strong>
            <span v-if="activity.language"> ({{ activity.language }})</span>
            <v-chip
              v-if="activity.occasion"
              class="tw:ml-2"
              color="purple"
              size="x-small"
              variant="tonal"
            >
              {{ activity.occasion }}
            </v-chip>
            <v-chip
              v-if="activity.is_unconfirmed"
              class="tw:ml-2"
              color="warning"
              size="x-small"
              variant="tonal"
            >
              Usual time, not confirmed
            </v-chip>
            <div>
              <router-link
                class="tw:text-indigo-600"
                :to="{ name: 'church.details', params: { churchId: activity.church.code_name } }"
              >
                {{ activity.church.name }}
              </router-link>
              <span class="tw:ml-2 tw:text-sm tw:text-gray-600">{{ place(activity.church) }}</span>
            </div>
            <p v-if="activity.note" class="tw:text-sm tw:text-gray-600">{{ activity.note }}</p>
          </div>
        </div>
      </v-timeline-item>
    </v-timeline>

    <div v-if="activities.length < total && activities.length" class="tw:p-4 tw:text-center">
      <v-btn color="primary" :loading="isLoading" variant="tonal" @click="$emit('load-more')">
        Show more
      </v-btn>
    </div>
  </v-sheet>
</template>
