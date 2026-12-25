<script setup>
  import { computed } from 'vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import { useForm } from '@/plugins';
  import { notify } from '@/utils';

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

  const submit = () => {
    form.put(`/api/v1/team-members/${props.member.id}`, {
      onSuccess: ({ data }) => {
        notify.success(`The roles of ${data.user.name} were changed.`);
        emit('updated', data);
        emit('close');
      },
      onError: () => notify.error('There was an error changing the roles.'),
    });
  };
</script>

<template>
  <v-dialog max-width="500" model-value persistent @keydown.esc="emit('close')">
    <v-card rounded :title="`Roles of ${member.user.name}`">
      <v-card-text>
        <v-select
          v-model="form.role_ids"
          chips
          color="primary"
          :disabled="form.processing"
          :error-messages="errors"
          item-title="name"
          item-value="id"
          :items="availableRoles"
          label="Roles"
          multiple
          no-data-text="Your team has no roles yet."
        />
      </v-card-text>

      <v-card-actions class="tw:justify-end tw:px-6 tw:py-4 tw:bg-gray-100">
        <SecondaryButton @click="emit('close')">Cancel</SecondaryButton>
        <PrimaryButton
          class="tw:ml-3"
          :disabled="form.processing"
          :loading="form.processing"
          @click="submit"
        >
          Save
        </PrimaryButton>
      </v-card-actions>
    </v-card>
  </v-dialog>
</template>
