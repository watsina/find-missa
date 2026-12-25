<script setup>
  import DialogModal from '@/components/DialogModal.vue';
  import PrimaryButton from '@/components/PrimaryButton.vue';
  import SecondaryButton from '@/components/SecondaryButton.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    priest: { type: Object, default: null },
    parish: { type: Object, required: true },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, isEditing, title, submit } = useRecordForm({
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
            label="Priest Name*"
            placeholder="Fr Priest"
            required
            type="text"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            class="tw:block tw:w-full tw:mt-1 tw:capitalize"
            :error="form.errors.parishable_id"
            label="Parish"
            :model-value="`${parish?.name} - ${parish?.city || ''}`"
            readonly
            type="text"
            variant="solo"
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.email"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.email"
            label="Email"
            placeholder="priest@email.com"
            required
          />
        </div>

        <div class="tw:mt-4">
          <TextInput
            v-model="form.phone"
            class="tw:block tw:w-full tw:mt-1"
            :error="form.errors.phone"
            label="Phone Number"
            placeholder="+256 777 777777"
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
        {{ isEditing ? 'Update Priest' : 'Add Priest' }}
      </PrimaryButton>
    </template>
  </dialog-modal>
</template>
