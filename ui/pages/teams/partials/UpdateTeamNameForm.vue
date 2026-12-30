<script setup>
  import { useForm } from '@/plugins';
  import FormSection from '@/components/FormSection.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const props = defineProps({
    team: { type: Object, required: true },
    canUpdateTeam: { type: Boolean, required: true },
  });

  const form = useForm({ name: props.team.name });

  // Reload, because the name is also in the menu.
  const submit = () => form.put('/api/v1/team', { onSuccess: () => window.location.reload() });
</script>

<template>
  <FormSection @submitted="submit">
    <template #title>Team name</template>

    <template #form>
      <TextInput
        v-model="form.name"
        :disabled="!canUpdateTeam"
        :error="form.errors.name"
        label="Team name"
        required
      />
    </template>

    <template v-if="canUpdateTeam" #actions>
      <PrimaryButton :loading="form.processing" type="submit">Save</PrimaryButton>
    </template>
  </FormSection>
</template>
