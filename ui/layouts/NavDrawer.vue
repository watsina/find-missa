<template>
  <v-navigation-drawer
    v-model="drawer"
    expand-on-hover
    :permanent="!$vuetify.display.mobile"
    :rail="!$vuetify.display.mobile ? rail : false"
  >
    <v-list :lines="false" nav>
      <v-list-item
        v-for="(item, i) in navigation"
        :key="i"
        color="primary"
        :to="{ name: item.routeName }"
        :value="item"
      >
        <template #prepend>
          <v-icon :icon="item.icon" :title="item.name"></v-icon>
        </template>
        <v-list-item-title class="tw:capitalize!">
          {{ item.name }}
        </v-list-item-title>
      </v-list-item>
    </v-list>
  </v-navigation-drawer>
</template>

<script setup>
  import { computed } from 'vue';
  import {
    mdiHomeAnalytics,
    mdiChurch,
    mdiHomeCity,
    mdiHomeGroup,
    mdiMap,
    mdiRunFast,
    mdiAccountDetailsOutline,
    mdiAccountGroup,
    mdiTimerStopOutline,
    mdiCalendarStar,
    mdiCalendarClock,
    mdiBookOpenPageVariant,
  } from '@mdi/js';
  import useAuthStore from '@/stores/useAuthStore';

  const authStore = useAuthStore();

  const drawer = defineModel('drawer', { type: Boolean });
  const rail = defineModel('rail', { type: Boolean });

  const links = [
    { name: 'dashboard', routeName: 'dashboard.index', icon: mdiHomeAnalytics },
    {
      name: 'dioceses',
      routeName: 'dioceses.index',
      icon: mdiMap,
      permission: 'dioceses.read',
    },
    {
      name: 'parishes',
      routeName: 'parishes.index',
      icon: mdiHomeCity,
      permission: 'parishes.read',
    },
    {
      name: 'sub parishes',
      routeName: 'sub-parishes.index',
      icon: mdiHomeGroup,
      permission: 'sub-parishes.read',
    },
    {
      name: 'churches',
      routeName: 'churches.index',
      icon: mdiChurch,
      permission: 'churches.read',
    },
    {
      name: 'activities',
      routeName: 'activities.index',
      icon: mdiRunFast,
      permission: 'activity-times.read',
    },
    {
      name: 'global exceptions',
      routeName: 'global-activity-exceptions.index',
      icon: mdiTimerStopOutline,
      permission: 'global-exceptions.read',
    },
    {
      name: 'holidays',
      routeName: 'holidays.index',
      icon: mdiCalendarStar,
      permission: 'holidays.read',
    },
    {
      name: 'schedule periods',
      routeName: 'schedule-periods.index',
      icon: mdiCalendarClock,
      permission: 'schedule-periods.read',
    },
    {
      name: 'priests',
      routeName: 'priests.index',
      icon: mdiAccountDetailsOutline,
      permission: 'priests.read',
    },
    { name: 'users', routeName: 'users.index', icon: mdiAccountGroup, adminOnly: true },
    { name: 'documentation', routeName: 'docs.index', icon: mdiBookOpenPageVariant },
  ];

  const navigation = computed(() =>
    links.filter(({ permission, adminOnly }) => {
      if (adminOnly) {
        return authStore.user.is_admin;
      }

      return !permission || authStore.hasPermission(permission);
    }),
  );
</script>
