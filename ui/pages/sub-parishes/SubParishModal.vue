<script setup>
  import { useRouter } from 'vue-router';
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    subParish: { type: Object, default: null },
    parish: { type: Object, required: true },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const router = useRouter();

  const { form, isEditing, title, submit, syncCodeName } = useRecordForm({
    url: '/api/v1/sub-parishes',
    label: 'Sub Parish',
    record: props.subParish,
    fields: {
      parish_id: props.parish.id,
      name: '',
      city: '',
      district: '',
      office_address: '',
      contact_email: '',
      website_url: '',
    },
    emit,
    onCreated: (record) =>
      router.push({ name: 'sub-parishes.show', params: { subParishId: record.id } }),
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
            label="Sub Parish Name*"
            placeholder="Kanja Sub Parish"
            required
            type="text"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            class="tw:block tw:w-full tw:mt-1 tw:capitalize"
            :error="form.errors.parish_id"
            label="Parish*"
            :model-value="parish?.name"
            readonly
            required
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
            v-model="form.contact_email"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.contact_email"
            label="Contact Email"
            placeholder="subParish@email.com"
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
            placeholder="www.subParish.com"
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
        type="submit"
        @click="submit"
      >
        {{ isEditing ? 'Update Sub Parish' : 'Add Sub Parish' }}
      </PrimaryButton>
    </template>
  </dialog-modal>
</template>
