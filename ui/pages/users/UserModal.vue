<script setup>
  import FormModal from '@/components/FormModal.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    user: { type: Object, default: null },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, title, submit } = useRecordForm({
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
  <FormModal :is-saving="form.processing" :title="title" @close="emit('close')" @submit="submit">
    <TextInput
      v-model="form.name"
      autofocus
      :error="form.errors.name"
      label="Name*"
      placeholder="Fr User"
    />

    <TextInput
      v-model="form.email"
      :error="form.errors.email"
      label="Email*"
      placeholder="user@email.com"
    />
  </FormModal>
</template>
