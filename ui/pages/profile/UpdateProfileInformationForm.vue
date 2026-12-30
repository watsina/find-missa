<script setup>
  import { computed, ref, watch } from 'vue';
  import { mdiCamera } from '@mdi/js';
  import { notify, useForm } from '@/plugins';
  import { deleteRecord } from '@/utils/deleteRecord';
  import EmailInput from '@/components/EmailInput.vue';
  import FileInput from '@/components/FileInput.vue';
  import FormSection from '@/components/FormSection.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import useAuthStore from '@/stores/useAuthStore';

  const authStore = useAuthStore();
  const user = computed(() => authStore.user);

  // PHP only reads uploaded files from a POST request, so Laravel gets the real
  // method from "_method".
  const form = useForm({
    _method: 'PUT',
    name: user.value.name,
    email: user.value.email,
    code: '',
    photo: null,
  });

  const preview = ref(null);

  watch(
    () => form.photo,
    (photo) => {
      URL.revokeObjectURL(preview.value);
      preview.value = photo ? URL.createObjectURL(photo) : null;
    },
  );

  const submit = () =>
    form.post('/api/v1/user/profile-information', {
      headers: { 'Content-Type': 'multipart/form-data' },
      onSuccess: ({ data }) => {
        form.photo = null;
        form.code = '';
        authStore.user = data;
        notify.success('Your profile was updated.');
      },
    });

  const deletePhoto = async () => {
    const isDeleted = await deleteRecord('/api/v1/auth/profile-photo', {
      question: 'Remove your photo? We will show your initials instead.',
      button: 'Remove',
      message: 'Your photo was removed.',
    });

    if (isDeleted) {
      window.location.reload();
    }
  };
</script>

<template>
  <FormSection @submitted="submit">
    <template #title>Profile</template>

    <template #description>Your name and photo, as other members of your team see them.</template>

    <template #form>
      <div class="tw:space-y-4">
        <img
          :alt="user.name"
          class="tw:h-40 tw:w-40 tw:rounded-full tw:object-cover"
          :src="preview ?? user.profile_photo_url"
        />

        <div class="tw:flex tw:items-center tw:gap-4">
          <FileInput
            v-model="form.photo"
            accept="image/png,image/jpeg,image/webp"
            density="compact"
            :error="form.errors.photo"
            label="New photo (JPG, PNG or WebP)"
            :prepend-icon="mdiCamera"
          />
          <SecondaryButton v-if="user.profile_photo_path" @click="deletePhoto">
            Remove photo
          </SecondaryButton>
        </div>

        <TextInput
          v-model="form.name"
          autocomplete="name"
          :error="form.errors.name"
          label="Name"
          required
        />
        <EmailInput
          v-model="form.email"
          v-model:code="form.code"
          autocomplete="email"
          :current="user.email"
          :errors="form.errors"
          label="Email"
          required
        />
      </div>
    </template>

    <template #actions>
      <PrimaryButton :loading="form.processing" type="submit">Save</PrimaryButton>
    </template>
  </FormSection>
</template>
