<script setup>
  import { ref } from 'vue';
  import { http, notify, useForm } from '@/plugins';
  import AppLayout from '@/layouts/AppLayout.vue';
  import FormSection from '@/components/FormSection.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import TextInput from '@/components/TextInput.vue';

  const countries = ref([]);
  const form = useForm({ name: '', country: null });

  // Laravel switches to the new team, so load everything again.
  const submit = () =>
    form.post('/api/v1/teams', {
      onSuccess: () => window.location.assign('/backoffice/dashboard'),
    });

  http
    .get('/api/v1/countries')
    .then(({ data }) => (countries.value = data.data))
    .catch((error) => notify.errorFromResponse(error));
</script>

<template>
  <AppLayout>
    <template #head>
      <h2>New Team</h2>
    </template>

    <v-container class="tw:py-10">
      <FormSection @submitted="submit">
        <template #title>Team details</template>

        <template #description>
          Each country has one team, which manages its dioceses, churches and schedules. You become
          the owner of this team.
        </template>

        <template #form>
          <div class="tw:space-y-4">
            <TextInput
              v-model="form.name"
              autofocus
              :error="form.errors.name"
              label="Name"
              required
            />
            <v-autocomplete
              v-model="form.country"
              :error-messages="form.errors.country"
              :items="countries"
              label="Country"
              required
            />
          </div>
        </template>

        <template #actions>
          <PrimaryButton :loading="form.processing" type="submit">Create</PrimaryButton>
        </template>
      </FormSection>
    </v-container>
  </AppLayout>
</template>
