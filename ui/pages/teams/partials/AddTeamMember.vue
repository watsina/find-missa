<script setup>
  import { notify, useForm } from '@/plugins';
  import FormSection from '@/components/FormSection.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';

  defineProps({
    availableRoles: { type: Array, required: true },
  });

  const team = defineModel('team', { type: Object, required: true });

  const form = useForm({ name: '', email: '', role_id: null });

  const roleProps = (role) => ({ title: role.name, subtitle: role.description, value: role.id });

  const invite = () =>
    form.post('/api/v1/team-invitations', {
      onSuccess: ({ data }) => {
        form.reset();
        // Inviting someone again replaces their first invitation.
        team.value.invitations = [
          ...team.value.invitations.filter(({ id }) => id !== data.id),
          data,
        ];
        notify.success(`We sent an invitation to ${data.email}.`);
      },
    });
</script>

<template>
  <FormSection @submitted="invite">
    <template #title>Invite someone</template>

    <template #description>
      They get an email with a link that works for 7 days. If it expires, invite them again.
    </template>

    <template #form>
      <div class="tw:space-y-4">
        <TextInput v-model="form.name" :error="form.errors.name" label="Name" required />
        <TextInput
          v-model="form.email"
          :error="form.errors.email"
          label="Email"
          required
          type="email"
        />
        <SelectInput
          v-model="form.role_id"
          :error="form.errors.role_id"
          :item-props="roleProps"
          :items="availableRoles"
          label="Role"
          no-data-text="Your team has no roles yet."
          required
        />
      </div>
    </template>

    <template #actions>
      <PrimaryButton :loading="form.processing" type="submit">Invite</PrimaryButton>
    </template>
  </FormSection>
</template>
