<script setup>
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    user: { type: Object, default: null },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, isEditing, title, submit } = useRecordForm({
    url: '/api/v1/users',
    label: 'User',
    record: props.user,
    fields: {
      name: '',
      email: '',
    },
    emit,
  });
</script>

<template>
  <dialog-modal max-width="600" show @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form>
        <div class="tw:mt-4">
          <TextInput
            v-model="form.name"
            autofocus
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.name"
            label="User Name*"
            placeholder="Fr User"
            required
            type="text"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.email"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.email"
            label="Email"
            placeholder="user@email.com"
            required
          />
        </div>
      </form>
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')"> Cancel </SecondaryButton>

      <PrimaryButton
        class="tw:ml-3 tw:capitalize"
        :disabled="form.processing"
        :loading="form.processing"
        @click="submit"
      >
        {{ isEditing ? 'Update User' : 'Add User' }}
      </PrimaryButton>
    </template>
  </dialog-modal>
</template>
