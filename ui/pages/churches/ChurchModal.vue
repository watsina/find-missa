<script setup>
  import { useRouter } from 'vue-router';
  import FormModal from '@/components/FormModal.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import SelectInput from '@/components/SelectInput.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    church: { type: Object, default: null },
    parish: { type: Object, required: true },
    parishType: {
      required: true,
      validator: (value) => ['parish', 'sub-parish'].includes(value),
    },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const router = useRouter();

  const { form, isEditing, title, submit, syncCodeName } = useRecordForm({
    url: '/api/v1/churches',
    label: 'Church',
    record: props.church,
    fields: {
      parishable_id: props.parish.id,
      name: '',
      type: '',
      latitude: '',
      longitude: '',
      contact_email: '',
      website_url: '',
      google_maps_link: '',
      contact_phone: '',
      street_address: '',
      city: props.parish.city ?? '',
      district: props.parish.district ?? '',
      postal_address: '',
    },
    emit,
    onCreated: (record) => router.push({ name: 'churches.show', params: { churchId: record.id } }),
  });

  const churchTypes =
    props.parishType === 'sub-parish'
      ? [{ title: 'Sub-parish church', value: 'sub-parish' }]
      : [
          { title: 'Parish Church', value: 'parish' },
          { title: 'Chapel', value: 'chapel' },
          { title: 'Cathedral', value: 'cathedral' },
          { title: 'Basilica', value: 'basilica' },
          { title: 'Minor Basilica', value: 'minor-basilica' },
        ];
</script>

<template>
  <FormModal :is-saving="form.processing" :title="title" @close="emit('close')" @submit="submit">
    <TextInput
      v-model="form.name"
      autofocus
      :error="form.errors.name"
      label="Church Name*"
      placeholder="Kanja Church"
    />

    <SelectInput v-model="form.type" :error="form.errors.type" :items="churchTypes" label="Type*" />

    <TextInput
      :error="form.errors.parishable_id"
      hint="Name of parish/subParish that the church belongs to."
      :label="parishType === 'sub-parish' ? 'Sub-parish*' : 'Parish*'"
      :model-value="`${parish?.name} - ${parish?.city || ''}`"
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
      v-model="form.google_maps_link"
      :error="form.errors.google_maps_link"
      label="Google Maps Link"
      type="url"
    />

    <TextInput
      v-model="form.website_url"
      :error="form.errors.website_url"
      label="Website"
      placeholder="https://www.church.com"
      type="url"
    />

    <TextInput
      v-model="form.latitude"
      :error="form.errors.latitude"
      label="Latitude*"
      placeholder="43.88"
    />

    <TextInput
      v-model="form.longitude"
      :error="form.errors.longitude"
      label="Longitude*"
      placeholder="93.78"
    />

    <TextInput
      v-model="form.contact_email"
      :error="form.errors.contact_email"
      label="Contact Email"
      placeholder="church@email.com"
      type="email"
    />

    <TextInput
      v-model="form.contact_phone"
      :error="form.errors.contact_phone"
      label="Contact Phone"
      placeholder="+256 700 000000"
    />

    <TextInput
      v-model="form.street_address"
      :error="form.errors.street_address"
      label="Street Address"
      placeholder="Plot 2, Kyadondo Road"
    />

    <TextInput
      v-model="form.postal_address"
      :error="form.errors.postal_address"
      label="Postal Address"
      placeholder="PO BOX 123 Kampala"
    />

    <template v-if="isEditing" #actions>
      <SecondaryButton :disabled="form.processing" @click="syncCodeName">
        Update web address
      </SecondaryButton>
    </template>
  </FormModal>
</template>
