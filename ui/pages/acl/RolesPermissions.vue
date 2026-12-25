<script setup>
  import { computed, ref } from 'vue';
  import AppLayout from '@/layouts/AppLayout.vue';
  import { http, notify } from '@/plugins';
  import { useRecordModal } from '@/composables';
  import useAuthStore from '@/stores/useAuthStore';
  import RoleExpansionPanel from './RoleExpansionPanel.vue';
  import RoleModal from './RoleModal.vue';
  import { mdiPlus, mdiShieldAccount } from '@mdi/js';

  const authStore = useAuthStore();
  const canManageRoles = computed(() => authStore.hasPermission('roles.write'));

  const roles = ref([]);
  const permissionCategories = ref([]);
  const isFetching = ref(true);
  const { isOpen, recordToEdit, open, close, add, replace } = useRecordModal(roles);

  // The API refuses permissions that the user doesn't have, so don't offer them.
  const grantableCategories = computed(() =>
    permissionCategories.value
      .map((category) => ({
        ...category,
        permissions: category.permissions.filter(({ name }) => authStore.hasPermission(name)),
      }))
      .filter((category) => category.permissions.length > 0),
  );

  const forget = (role) => {
    roles.value = roles.value.filter(({ id }) => id !== role.id);
  };

  Promise.all([http.get('/api/v1/roles'), http.get('/api/v1/permissions/categories')])
    .then(([rolesResponse, categoriesResponse]) => {
      roles.value = rolesResponse.data.data;
      permissionCategories.value = categoriesResponse.data.data;
    })
    .catch((error) => notify.errorFromResponse(error))
    .finally(() => (isFetching.value = false));
</script>

<template>
  <AppLayout>
    <template #head>
      <div class="tw:flex tw:items-center tw:justify-between">
        <h2>Roles & Permissions</h2>
        <v-btn
          v-if="canManageRoles"
          color="primary"
          :prepend-icon="mdiPlus"
          size="small"
          @click="open()"
        >
          Create Role
        </v-btn>
      </div>
    </template>

    <v-container class="tw:py-10">
      <v-skeleton-loader v-if="isFetching" type="list-item-three-line@3" />

      <v-empty-state
        v-else-if="!roles.length"
        :icon="mdiShieldAccount"
        :text="`Roles say what the members of ${authStore.current_team.name} can do.`"
        title="No roles yet"
      />

      <v-expansion-panels v-else>
        <RoleExpansionPanel
          v-for="role in roles"
          :key="role.id"
          :can-edit="canManageRoles"
          :permission-categories="permissionCategories"
          :role="role"
          @deleted="forget(role)"
          @edit="open(role)"
        />
      </v-expansion-panels>
    </v-container>

    <RoleModal
      v-if="isOpen"
      :permission-categories="grantableCategories"
      :role="recordToEdit"
      @close="close"
      @created="add"
      @updated="replace"
    />
  </AppLayout>
</template>
