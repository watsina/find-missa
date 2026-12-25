<script setup>
  import { computed, ref } from 'vue';
  import groupBy from 'lodash/groupBy';
  import { http, notify } from '@/plugins';
  import dayjs from '@/utils/date';
  import useAuthStore from '@/stores/useAuthStore';

  const VERBS = { created: 'added', updated: 'changed', deleted: 'deleted' };

  const authStore = useAuthStore();
  const logs = ref([]);
  const isLoading = ref(true);

  const logsByDay = computed(() =>
    groupBy(logs.value, (log) => dayjs(log.occurred_at).format('dddd D MMMM YYYY')),
  );

  function describe({ action, entity_type, subject }) {
    if (entity_type === 'login') {
      return 'logged in';
    }

    if (action === 'imported') {
      return `replaced all data of ${subject}`;
    }

    // Such as "schedule-override" and "subParish".
    const kind = entity_type.replace(/([A-Z])/g, '-$1').toLowerCase();
    const name = { 'schedule-override': 'exception' }[kind] ?? kind.replaceAll('-', ' ');

    return `${VERBS[action] ?? action} ${name}${subject ? `: ${subject}` : ''}`;
  }

  http
    .get('/api/v1/action-logs')
    .then(({ data }) => (logs.value = data.data))
    .catch((error) => notify.errorFromResponse(error))
    .finally(() => (isLoading.value = false));
</script>

<template>
  <v-card title="Latest activity">
    <v-skeleton-loader v-if="isLoading" type="list-item-avatar-two-line@5" />
    <v-card-text v-else-if="!logs.length">Nothing has happened yet.</v-card-text>

    <v-list v-for="(items, day) in logsByDay" v-else :key="day" lines="two">
      <v-list-subheader>{{ day }}</v-list-subheader>
      <v-list-item
        v-for="log in items"
        :key="log.id"
        :prepend-avatar="log.user?.profile_photo_url"
        :subtitle="dayjs(log.occurred_at).format('HH:mm')"
      >
        <v-list-item-title>
          <strong>{{
            log.user?.id === authStore.user.id ? 'You' : (log.user?.name ?? 'The system')
          }}</strong>
          {{ describe(log) }}
        </v-list-item-title>
      </v-list-item>
    </v-list>
  </v-card>
</template>
