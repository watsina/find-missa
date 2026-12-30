<script setup>
  import { computed } from 'vue';
  import dayjs from 'dayjs';
  import { ACTIVITY_TYPES } from '@/utils/activitySearch';

  const props = defineProps({
    search: { type: Object, required: true },
    activities: { type: Array, required: true },
    /** How many times there are, including the ones that aren't loaded yet. */
    total: { type: Number, required: true },
    /** At how many churches. */
    churches: { type: Number, required: true },
    isLoading: { type: Boolean, default: false },
  });

  defineEmits(['load-more']);

  const date = computed(() =>
    dayjs(props.search.date).isSame(dayjs(), 'day')
      ? 'Today'
      : dayjs(props.search.date).format('dddd D MMMM YYYY'),
  );

  // One church can have several times, so say both.
  const count = computed(() => {
    const { title } = ACTIVITY_TYPES.find(({ value }) => value === props.search.type);
    const times = `${props.total} ${title} ${props.total === 1 ? 'time' : 'times'}`;

    return `${times} at ${props.churches} ${props.churches === 1 ? 'church' : 'churches'}`;
  });

  const place = ({ district, city }) => [city, district].filter(Boolean).join(', ');
</script>

<template>
  <v-sheet>
    <v-divider />
    <div class="tw:flex tw:justify-between tw:p-4 tw:font-medium" role="status">
      <span>
        {{ date
        }}<template v-if="search.start_time !== '00:00'">, from {{ search.start_time }}</template>
      </span>
      <span v-if="activities.length || !isLoading">{{ count }}</span>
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
