<script setup>
  import FormModal from '@/components/FormModal.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    priest: { type: Object, default: null },
    parish: { type: Object, required: true },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, title, submit } = useRecordForm({
    url: '/api/v1/priests',
    label: 'Priest',
    record: props.priest,
    fields: {
      parish_id: props.parish.id,
      name: '',
      email: '',
      phone: '',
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
      label="Priest Name*"
      placeholder="Fr Priest"
    />

    <TextInput
      :error="form.errors.parishable_id"
      label="Parish"
      :model-value="`${parish?.name} - ${parish?.city || ''}`"
      readonly
      variant="solo"
    />

    <TextInput
      v-model="form.email"
      :error="form.errors.email"
      label="Email"
      placeholder="priest@email.com"
    />

    <TextInput
      v-model="form.phone"
      :error="form.errors.phone"
      label="Phone Number"
      placeholder="+256 777 777777"
    />
  </FormModal>
</template>
