<script setup>
  import { deleteRecord } from '@/utils/deleteRecord';
  import ActionSection from '@/components/ActionSection.vue';

  const team = defineModel('team', { type: Object, required: true });

  const withdraw = async (invitation) => {
    const isDeleted = await deleteRecord(`/api/v1/team-invitations/${invitation.id}`, {
      question: `Withdraw the invitation of ${invitation.email}? The link in their email stops working.`,
      button: 'Withdraw',
      message: 'The invitation was withdrawn.',
    });

    if (isDeleted) {
      team.value.invitations = team.value.invitations.filter(({ id }) => id !== invitation.id);
    }
  };
</script>

<template>
  <ActionSection>
    <template #title>Pending invitations</template>

    <template #description>
      These people got an email with a link, but haven't joined your team yet.
    </template>

    <template #content>
      <v-list lines="two">
        <v-list-item
          v-for="invitation in team.invitations"
          :key="invitation.id"
          :subtitle="invitation.email"
          :title="`${invitation.name} (${invitation.role?.name ?? 'No role'})`"
        >
          <template #append>
            <v-btn color="error" size="small" variant="text" @click="withdraw(invitation)">
              Withdraw
            </v-btn>
          </template>
        </v-list-item>
      </v-list>
    </template>
  </ActionSection>
</template>
