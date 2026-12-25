<script setup>
  import { useRouter } from 'vue-router';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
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
  <dialog-modal show @close="emit('close')">
    <template #title>{{ title }}</template>

    <template #content>
      <form>
        <div class="tw:mt-4">
          <TextInput
            v-model="form.name"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.name"
            label="Diocese Name*"
            placeholder="Kabale Diocese"
            required
            type="text"
          />
        </div>

        <div class="tw:mt-4">
          <SelectInput
            v-model="form.type"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.type"
            :items="dioceseTypes"
            label="Type*"
            placeholder="diocese"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.contact_email"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.contact_email"
            label="Contact Email"
            placeholder="diocese@email.com"
            required
            type="email"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.website_url"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.website_url"
            label="Website Url"
            placeholder="www.diocese.com"
            required
            type="url"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.office_address"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.office_address"
            label="Office Address"
            placeholder="Office Address"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.postal_address"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.postal_address"
            label="Postal Address"
            placeholder="Postal Address"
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
        {{ isEditing ? 'Update diocese' : 'Add diocese' }}
      </PrimaryButton>
    </template>
  </dialog-modal>
</template>
