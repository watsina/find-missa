<script setup>
  import { useRouter } from 'vue-router';
  import FormModal from '@/components/FormModal.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    diocese: { type: Object, default: null },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const router = useRouter();

  const { form, isEditing, title, submit, syncCodeName } = useRecordForm({
    url: '/api/v1/dioceses',
    label: 'Diocese',
    record: props.diocese,
    fields: {
      name: '',
      type: '',
      office_address: '',
      postal_address: '',
      contact_email: '',
      website_url: '',
    },
    emit,
    onCreated: (record) =>
      router.push({ name: 'dioceses.show', params: { dioceseId: record.code_name } }),
  });

  const dioceseTypes = [
    { title: 'Diocese', value: 'diocese' },
    { title: 'Archdiocese', value: 'archdiocese' },
  ];
</script>

<template>
  <FormModal :is-saving="form.processing" :title="title" @close="emit('close')" @submit="submit">
    <TextInput
      v-model="form.name"
      :error="form.errors.name"
      label="Diocese Name*"
      placeholder="Kabale Diocese"
    />

    <SelectInput
      v-model="form.type"
      :error="form.errors.type"
      :items="dioceseTypes"
      label="Type*"
      placeholder="diocese"
    />

    <TextInput
      v-model="form.contact_email"
      :error="form.errors.contact_email"
      label="Contact Email"
      placeholder="diocese@email.com"
      type="email"
    />

    <TextInput
      v-model="form.website_url"
      :error="form.errors.website_url"
      label="Website"
      placeholder="https://www.diocese.com"
      type="url"
    />

    <TextInput
      v-model="form.office_address"
      :error="form.errors.office_address"
      label="Office Address"
      placeholder="Office Address"
    />

    <TextInput
      v-model="form.postal_address"
      :error="form.errors.postal_address"
      label="Postal Address"
      placeholder="Postal Address"
    />

    <template v-if="isEditing" #actions>
      <SecondaryButton :disabled="form.processing" @click="syncCodeName">
        Update web address
      </SecondaryButton>
    </template>
  </FormModal>
</template>
