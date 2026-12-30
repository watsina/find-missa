<script setup>
  import { computed, onMounted, ref } from 'vue';
  import AppLayout from '@/layouts/AppLayout.vue';
  import UpdateTeamNameForm from './partials/UpdateTeamNameForm.vue';
  import TeamMembers from './partials/TeamMembers.vue';
  import AddTeamMember from './partials/AddTeamMember.vue';
  import TeamInvitations from './partials/TeamInvitations.vue';
  import DataManagement from './partials/DataManagement.vue';
  import { http, notify } from '@/plugins';
  import useAuthStore from '@/stores/useAuthStore';

  const authStore = useAuthStore();

  const team = ref(null);
  const roles = ref([]);
  const isFetching = ref(true);

  const isAdmin = computed(() => authStore.user?.is_admin);
  const canManageMembers = computed(() => authStore.hasPermission('team-members.write'));
  const isOwner = computed(() => team.value?.owner?.id === authStore.user?.id);

  onMounted(async () => {
    try {
      const [teamResponse, rolesResponse] = await Promise.all([
        http.get('/api/v1/team'),
        canManageMembers.value ? http.get('/api/v1/roles') : null,
      ]);

      team.value = teamResponse.data.data;
      roles.value = rolesResponse?.data.data ?? [];
    } catch (error) {
      notify.errorFromResponse(error);
    } finally {
      isFetching.value = false;
    }
  });
</script>

<template>
  <AppLayout>
    <template #head>
      <h2 class="tw:font-semibold tw:text-xl tw:text-gray-800 tw:leading-tight">Team Settings</h2>
    </template>

    <v-container>
      <v-row class="tw:max-w-7xl tw:mx-auto tw:py-10 tw:sm:px-6 tw:lg:px-8">
        <v-col v-if="isFetching" cols="12">
          <v-skeleton-loader type="card-avatar"></v-skeleton-loader>
        </v-col>

        <v-col v-else-if="!team" cols="12">
          <v-card>
            <v-card-text> No team found </v-card-text>
          </v-card>
        </v-col>
        <v-col v-else cols="12">
          <UpdateTeamNameForm :can-update-team="isAdmin || isOwner" :team="team" />

          <template v-if="canManageMembers">
            <AddTeamMember v-model:team="team" :available-roles="roles" class="tw:mt-10" />

            <TeamInvitations v-if="team.invitations.length" v-model:team="team" class="tw:mt-10" />
          </template>

          <TeamMembers v-model:team="team" :available-roles="roles" class="tw:mt-10" />

          <!-- Data Management (Admin only) -->
          <DataManagement v-if="isAdmin" class="tw:mt-10" :team="team" />
        </v-col>
      </v-row>
    </v-container>
  </AppLayout>
</template>
