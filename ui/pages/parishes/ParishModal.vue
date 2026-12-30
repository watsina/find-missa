<script setup>
  import { useRouter } from 'vue-router';
  import FormModal from '@/components/FormModal.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    parish: { type: Object, default: null },
    diocese: { type: Object, required: true },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const router = useRouter();

  const { form, isEditing, title, submit, syncCodeName } = useRecordForm({
    url: '/api/v1/parishes',
    label: 'Parish',
    record: props.parish,
    fields: {
      diocese_id: props.diocese.id,
      name: '',
      city: '',
      district: '',
      office_address: '',
      contact_email: '',
      website_url: '',
    },
    emit,
    onCreated: (record) => router.push({ name: 'parishes.show', params: { parishId: record.id } }),
  });
</script>

<template>
  <FormModal :is-saving="form.processing" :title="title" @close="emit('close')" @submit="submit">
    <TextInput
      v-model="form.name"
      autofocus
      :error="form.errors.name"
      label="Parish Name*"
      placeholder="Christ The King - Kampala"
    />

    <TextInput
      :error="form.errors.diocese_id"
      label="Diocese*"
      :model-value="diocese?.name"
      readonly
      variant="solo"
    />

    <TextInput
      v-model="form.city"
      :error="form.errors.city"
      label="City/Town*"
      placeholder="Kampala"
    />

    <TextInput
      v-model="form.district"
      :error="form.errors.district"
      label="District/State*"
      placeholder="Kampala"
    />

    <TextInput
      v-model="form.office_address"
      :error="form.errors.office_address"
      label="Office Address"
      placeholder="Office Address"
    />

    <TextInput
      v-model="form.contact_email"
      :error="form.errors.contact_email"
      label="Contact Email"
      placeholder="parish@email.com"
      type="email"
    />

    <TextInput
      v-model="form.website_url"
      :error="form.errors.website_url"
      label="Website"
      placeholder="https://www.parish.com"
      type="url"
    />

    <template v-if="isEditing" #actions>
      <SecondaryButton :disabled="form.processing" @click="syncCodeName">
        Update web address
      </SecondaryButton>
    </template>
  </FormModal>
</template>
