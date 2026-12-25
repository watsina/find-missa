import { defineStore } from 'pinia';

const auth = window.Auth || {};

export default defineStore('authStore', {
  state: () => {
    return {
      user: auth?.user || {},
      current_team: auth?.current_team || {},
      permissions: auth?.permissions || [],
      all_teams: Object.values(auth?.all_teams || []) || [],
    };
  },
  getters: {
    hasUser: (state) => !!state.user?.id,
  },
  actions: {
    hasPermission(permission) {
      return !!this.user?.is_admin || this.permissions.includes(permission);
    },
    updateUser(newData) {
      if (!newData) {
        return;
      }

      this.user = newData;
    },
  },
});
