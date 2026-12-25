<script setup>
  import { computed } from 'vue';
  import { notify, useForm } from '@/plugins';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';

  const props = defineProps({
    member: { type: Object, required: true },
    availableRoles: { type: Array, required: true },
  });

  const emit = defineEmits(['close', 'updated']);

  const form = useForm({
    role_ids: props.member.user.roles.map((role) => role.id),
  });

  // Laravel reports a refused role as "role_ids.0", "role_ids.1" and so on.
  const errors = computed(() => Object.values(form.errors).flat());

  const submit = () =>
    form.put(`/api/v1/team-members/${props.member.id}`, {
      onSuccess: ({ data }) => {
        notify.success(`The roles of ${data.user.name} were changed.`);
        emit('updated', data);
        emit('close');
      },
    });
</script>

<template>
  <DialogModal @close="emit('close')">
    <template #title>Roles of {{ member.user.name }}</template>

    <template #content>
      <v-select
        v-model="form.role_ids"
        chips
        color="primary"
        :error-messages="errors"
        item-title="name"
        item-value="id"
        :items="availableRoles"
        label="Roles"
        multiple
        no-data-text="Your team has no roles yet."
      />
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
      <PrimaryButton class="tw:ml-3" :loading="form.processing" @click="submit">Save</PrimaryButton>
    </template>
  </DialogModal>
</template>
