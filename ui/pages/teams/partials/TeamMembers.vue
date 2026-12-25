<script setup>
  import { computed, ref } from 'vue';
  import ActionSection from '@/components/ActionSection.vue';
  import ConfirmationModal from '@/components/ConfirmationModal.vue';
  import DangerButton from '@/components/DangerButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import SectionBorder from '@/components/SectionBorder.vue';
  import MemberRolesModal from './MemberRolesModal.vue';
  import useAuthStore from '@/stores/useAuthStore';
  import { http } from '@/plugins';
  import { notify } from '@/utils';

  defineProps({
    availableRoles: { type: Array, required: true },
  });

  const team = defineModel('team', { type: Object, required: true });

  const authStore = useAuthStore();
  const canManageMembers = computed(() => authStore.hasPermission('team-members.write'));

  const memberToEdit = ref(null);
  const memberToRemove = ref(null);
  const isRemoving = ref(false);

  const isOwner = (member) => member.user.id === team.value.owner_id;
  const isMe = (member) => member.user.id === authStore.user.id;
  const rolesOf = (member) =>
    isOwner(member) ? 'Owner' : member.user.roles.map((role) => role.name).join(', ') || 'No role';

  const replaceMember = (updated) => {
    team.value.members = team.value.members.map((member) =>
      member.id === updated.id ? updated : member,
    );
  };

  const removeMember = async () => {
    const member = memberToRemove.value;
    isRemoving.value = true;

    try {
      await http.delete(`/api/v1/team-members/${member.id}`);

      if (isMe(member)) {
        window.location.assign('/');
        return;
      }

      team.value.members = team.value.members.filter(({ id }) => id !== member.id);
      notify.success(`${member.user.name} is no longer a member of the team.`);
    } catch (error) {
      notify.error(http.getErrorMessageFromResponse(error));
    } finally {
      memberToRemove.value = null;
      isRemoving.value = false;
    }
  };
</script>

<template>
  <div v-if="team.members.length > 0">
    <SectionBorder />

    <MemberRolesModal
      v-if="memberToEdit"
      :available-roles="availableRoles"
      :member="memberToEdit"
      @close="memberToEdit = null"
      @updated="replaceMember"
    />

    <ConfirmationModal :show="!!memberToRemove" @close="memberToRemove = null">
      <template #title>
        {{ memberToRemove && isMe(memberToRemove) ? 'Leave Team' : 'Remove Team Member' }}
      </template>

      <template #content>
        <template v-if="memberToRemove && isMe(memberToRemove)">
          Are you sure you want to leave {{ team.name }}? You need a new invitation to come back.
        </template>
        <template v-else>
          Are you sure you want to remove {{ memberToRemove?.user.name }} from {{ team.name }}?
        </template>
      </template>

      <template #footer>
        <SecondaryButton @click="memberToRemove = null">Cancel</SecondaryButton>
        <DangerButton
          class="ms-3"
          :disabled="isRemoving"
          :loading="isRemoving"
          @click="removeMember"
        >
          {{ memberToRemove && isMe(memberToRemove) ? 'Leave' : 'Remove' }}
        </DangerButton>
      </template>
    </ConfirmationModal>

    <ActionSection class="tw:mt-10 tw:sm:mt-0">
      <template #title>Team Members</template>

      <template #description>All of the people that are part of this team.</template>

      <template #content>
        <v-list lines="two">
          <v-list-item
            v-for="member in team.members"
            :key="member.id"
            :prepend-avatar="member.user.profile_photo_url"
            :subtitle="rolesOf(member)"
            :title="member.user.name"
          >
            <template v-if="!isOwner(member)" #append>
              <v-btn
                v-if="canManageMembers"
                color="primary"
                size="x-small"
                variant="text"
                @click="memberToEdit = member"
              >
                Change roles
              </v-btn>
              <v-btn
                v-if="canManageMembers || isMe(member)"
                color="error"
                size="x-small"
                variant="text"
                @click="memberToRemove = member"
              >
                {{ isMe(member) ? 'Leave' : 'Remove' }}
              </v-btn>
            </template>
          </v-list-item>
        </v-list>
      </template>
    </ActionSection>
  </div>
</template>
