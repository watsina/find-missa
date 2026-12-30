<script setup>
  import { computed, ref } from 'vue';
  import { deleteRecord } from '@/utils/deleteRecord';
  import ActionSection from '@/components/ActionSection.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import MemberRolesModal from './MemberRolesModal.vue';

  defineProps({
    availableRoles: { type: Array, required: true },
  });

  const team = defineModel('team', { type: Object, required: true });

  const authStore = useAuthStore();
  const canManageMembers = computed(() => authStore.hasPermission('team-members.write'));

  const memberToEdit = ref(null);

  // An owner can also have been invited to their own team. Show them only once.
  const others = computed(() =>
    team.value.members.filter(({ user }) => user.id !== team.value.owner.id),
  );
  const isMe = (member) => member.user.id === authStore.user.id;
  const rolesOf = (member) => member.user.roles.map((role) => role.name).join(', ') || 'No role';

  const replaceMember = (updated) => {
    team.value.members = team.value.members.map((member) =>
      member.id === updated.id ? updated : member,
    );
  };

  const remove = async (member) => {
    const isDeleted = await deleteRecord(
      `/api/v1/team-members/${member.id}`,
      isMe(member)
        ? {
            title: `Leave ${team.value.name}?`,
            question: 'You need a new invitation to come back.',
            button: 'Leave',
            message: 'You left the team.',
          }
        : {
            title: `Remove ${member.user.name}?`,
            question: `They can no longer work in ${team.value.name}. Their account stays.`,
            button: 'Remove',
            message: `${member.user.name} is no longer a member of the team.`,
          },
    );

    if (isDeleted && isMe(member)) {
      window.location.assign('/');
    } else if (isDeleted) {
      team.value.members = team.value.members.filter(({ id }) => id !== member.id);
    }
  };
</script>

<template>
  <ActionSection>
    <template #title>Team members</template>

    <template #description>Everyone who can work in this team, and their roles.</template>

    <template #content>
      <MemberRolesModal
        v-if="memberToEdit"
        :available-roles="availableRoles"
        :member="memberToEdit"
        @close="memberToEdit = null"
        @updated="replaceMember"
      />

      <v-list lines="two">
        <v-list-item
          :prepend-avatar="team.owner.profile_photo_url"
          subtitle="Owner, who can do everything"
          :title="team.owner.name"
        />
        <v-list-item
          v-for="member in others"
          :key="member.id"
          :prepend-avatar="member.user.profile_photo_url"
          :subtitle="rolesOf(member)"
          :title="member.user.name"
        >
          <template #append>
            <v-btn
              v-if="canManageMembers"
              color="primary"
              size="small"
              variant="text"
              @click="memberToEdit = member"
            >
              Change roles
            </v-btn>
            <v-btn
              v-if="canManageMembers || isMe(member)"
              color="error"
              size="small"
              variant="text"
              @click="remove(member)"
            >
              {{ isMe(member) ? 'Leave' : 'Remove' }}
            </v-btn>
          </template>
        </v-list-item>
      </v-list>
    </template>
  </ActionSection>
</template>
