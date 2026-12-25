<script setup>
  import { mdiDeleteCircleOutline, mdiPencilOutline } from '@mdi/js';
  import { deleteRecord } from '@/utils/deleteRecord';

  const props = defineProps({
    role: { type: Object, required: true },
    permissionCategories: { type: Array, required: true },
    canEdit: { type: Boolean, default: false },
  });

  const emit = defineEmits(['edit', 'deleted']);

  const hasPermission = ({ name }) => props.role.permissions.some((own) => own.name === name);

  const remove = async () => {
    const isDeleted = await deleteRecord(`/api/v1/roles/${props.role.id}`, {
      title: `Delete ${props.role.name}?`,
      question: 'Members who have this role lose its permissions.',
      message: 'Role was deleted.',
    });

    if (isDeleted) {
      emit('deleted');
    }
  };
</script>

<template>
  <v-expansion-panel>
    <v-expansion-panel-title>
      <span class="tw:font-medium">{{ role.name }}</span>
      <span class="tw:ml-3 tw:text-sm tw:text-gray-500">{{ role.description }}</span>
    </v-expansion-panel-title>

    <v-expansion-panel-text>
      <div v-if="canEdit" class="tw:flex tw:gap-2 tw:pt-2">
        <v-btn :prepend-icon="mdiPencilOutline" size="small" variant="tonal" @click="emit('edit')">
          Edit
        </v-btn>
        <v-btn
          color="error"
          :prepend-icon="mdiDeleteCircleOutline"
          size="small"
          variant="tonal"
          @click="remove"
        >
          Delete
        </v-btn>
      </div>

      <div class="tw:space-y-4 tw:pt-4">
        <div v-for="category in permissionCategories" :key="category.key">
          <h4 class="tw:mb-2 tw:font-medium tw:text-gray-700">
            {{ category.label }}
            ({{ category.permissions.filter(hasPermission).length }} of
            {{ category.permissions.length }})
          </h4>
          <v-chip
            v-for="permission in category.permissions"
            :key="permission.name"
            class="tw:mr-2"
            :color="hasPermission(permission) ? 'success' : 'grey'"
            size="small"
            :variant="hasPermission(permission) ? 'flat' : 'outlined'"
          >
            {{ permission.name }}
          </v-chip>
        </div>
      </div>
    </v-expansion-panel-text>
  </v-expansion-panel>
</template>
