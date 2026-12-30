<script setup>
  import { ref } from 'vue';
  import difference from 'lodash/difference';
  import intersection from 'lodash/intersection';
  import union from 'lodash/union';
  import { mdiChevronDown, mdiChevronUp } from '@mdi/js';
  import FormModal from '@/components/FormModal.vue';
  import TextInput from '@/components/TextInput.vue';
  import { useRecordForm } from '@/composables';

  const props = defineProps({
    role: { type: Object, default: null },
    permissionCategories: { type: Array, default: () => [] },
  });

  const emit = defineEmits(['created', 'updated', 'close']);

  const { form, title, submit } = useRecordForm({
    url: '/api/v1/roles',
    label: 'Role',
    record: props.role,
    fields: {
      name: '',
      description: '',
      permissions: [],
    },
    emit,
  });

  const expandedPanels = ref([]);

  const namesIn = (category) => category.permissions.map(({ name }) => name);
  const selectedIn = (category) => intersection(form.permissions, namesIn(category));
  const isFullySelected = (category) => selectedIn(category).length === category.permissions.length;

  /** Select the whole category, or nothing in it. */
  const toggle = (category) => {
    form.permissions = isFullySelected(category)
      ? difference(form.permissions, namesIn(category))
      : union(form.permissions, namesIn(category));
  };
</script>

<template>
  <FormModal
    :is-saving="form.processing"
    max-width="700"
    :title="title"
    @close="emit('close')"
    @submit="submit"
  >
    <div class="tw:grid tw:grid-cols-1 tw:gap-4">
      <div>
        <TextInput
          v-model="form.name"
          class="tw:block tw:w-full"
          :error="form.errors.name"
          label="Name*"
          placeholder="e.g. Content Editor"
          required
        />
      </div>

      <div>
        <TextInput
          v-model="form.description"
          class="tw:block tw:w-full"
          :error="form.errors.description"
          label="Description"
          placeholder="Brief description of this role"
        />
      </div>

      <div v-if="permissionCategories.length > 0">
        <label class="tw:block tw:text-sm tw:font-medium tw:text-gray-700 tw:mb-2">
          Permissions
        </label>

        <v-expansion-panels v-model="expandedPanels" multiple variant="accordion">
          <v-expansion-panel
            v-for="category in permissionCategories"
            :key="category.key"
            :value="category.key"
          >
            <v-expansion-panel-title>
              <div class="tw:flex tw:items-center tw:gap-3">
                <v-checkbox
                  color="primary"
                  density="compact"
                  hide-details
                  :indeterminate="selectedIn(category).length > 0 && !isFullySelected(category)"
                  :model-value="isFullySelected(category)"
                  @click.stop
                  @update:model-value="toggle(category)"
                />
                <span class="tw:font-medium">{{ category.label }}</span>
                <v-chip class="tw:ml-2" size="x-small" variant="tonal">
                  {{ selectedIn(category).length }}
                  / {{ category.permissions.length }}
                </v-chip>
              </div>
              <template #actions="{ expanded }">
                <v-icon :icon="expanded ? mdiChevronUp : mdiChevronDown" />
              </template>
            </v-expansion-panel-title>

            <v-expansion-panel-text>
              <div class="tw:space-y-1">
                <div
                  v-for="permission in category.permissions"
                  :key="permission.name"
                  class="tw:flex tw:items-center tw:py-1"
                >
                  <v-checkbox
                    v-model="form.permissions"
                    color="primary"
                    density="compact"
                    hide-details
                    :value="permission.name"
                  >
                    <template #label>
                      <div>
                        <span class="tw:font-medium">{{ permission.name }}</span>
                        <span
                          v-if="permission.description"
                          class="tw:text-gray-500 tw:text-sm tw:ml-2"
                        >
                          - {{ permission.description }}
                        </span>
                      </div>
                    </template>
                  </v-checkbox>
                </div>
              </div>
            </v-expansion-panel-text>
          </v-expansion-panel>
        </v-expansion-panels>
      </div>

      <div v-else class="tw:text-center tw:py-4 tw:text-gray-500 tw:bg-gray-50 tw:rounded-lg">
        You have no permissions to give.
      </div>
    </div>
  </FormModal>
</template>
