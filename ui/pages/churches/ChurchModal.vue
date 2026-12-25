<script setup>
  import { useRouter } from 'vue-router';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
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
      ? [{ title: 'SubParish', value: 'sub-parish' }]
      : [
          { title: 'Parish Church', value: 'parish' },
          { title: 'Chapel', value: 'chapel' },
          { title: 'Cathedral', value: 'cathedral' },
          { title: 'Basilica', value: 'basilica' },
          { title: 'Minor Basilica', value: 'minor-basilica' },
        ];
</script>

<template>
  <dialog-modal height="600" max-width="500" scrollable show @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form>
        <div class="tw:mt-4">
          <TextInput
            v-model="form.name"
            autofocus
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.name"
            label="Church Name*"
            placeholder="Kanja Church"
            required
            type="text"
          />
        </div>

        <div class="tw:mt-4">
          <SelectInput
            v-model="form.type"
            class="tw:block tw:w-full tw:mt-1 tw:capitalize"
            :error="form.errors.type"
            :items="churchTypes"
            label="Type*"
            required
            type="text"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            class="tw:block tw:w-full tw:mt-1 tw:capitalize"
            :error="form.errors.parishable_id"
            hint="Name of parish/subParish that the church belongs to."
            :label="parishType === 'sub-parish' ? 'SubParish*' : 'Parish*'"
            :model-value="`${parish?.name} - ${parish?.city || ''}`"
            readonly
            type="text"
            variant="solo"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.city"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.city"
            label="City/Town*"
            placeholder="Kampala"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.district"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.district"
            label="District/State*"
            placeholder="Kampala"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.google_maps_link"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.google_maps_link"
            label="Google Maps Link*"
            required
            type="url"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.website_url"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.website_url"
            label="Website Url"
            placeholder="www.church.com"
            required
            type="url"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.latitude"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.latitude"
            label="Latitude"
            placeholder="43.88"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.longitude"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.longitude"
            label="Longitude"
            placeholder="93.78"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.contact_email"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.contact_email"
            label="Contact Email"
            placeholder="church@email.com"
            required
            type="email"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.contact_phone"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.contact_phone"
            label="Contact Phone"
            placeholder="+256 700 000000"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.street_address"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.street_address"
            label="Street Address"
            placeholder="Plot 2, Kyadondo Road"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.postal_address"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.postal_address"
            label="Postal Address"
            placeholder="PO BOX 123 Kampala"
            required
          />
        </div>
      </form>
    </template>

    <template #footer>
      <SecondaryButton @click="emit('close')"> Cancel </SecondaryButton>

      <SecondaryButton
        v-if="isEditing"
        class="tw:ml-3"
        :disabled="form.processing"
        :loading="form.processing"
        @click="syncCodeName"
      >
        Sync Code Name
      </SecondaryButton>

      <PrimaryButton
        class="tw:ml-3 tw:capitalize"
        :disabled="form.processing"
        :loading="form.processing"
        @click="submit"
      >
        {{ isEditing ? 'Update Church' : 'Add Church' }}
      </PrimaryButton>
    </template>
  </dialog-modal>
</template>
