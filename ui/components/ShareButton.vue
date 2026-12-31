<script setup>
  import { computed, ref } from 'vue';
  import {
    mdiClose,
    mdiContentCopy,
    mdiEmailOutline,
    mdiFacebook,
    mdiShareVariantOutline,
    mdiWhatsapp,
  } from '@mdi/js';
  import { notify } from '@/plugins';

  // The X logo, which @mdi/js doesn't have.
  const X_ICON =
    'M18.901 1.153h3.68l-8.04 9.19L24 22.846h-7.406l-5.8-7.584-6.638 7.584H.474l8.6-9.83L0 1.154h7.594l5.243 6.932zM17.61 20.644h2.039L6.486 3.24H4.298z';

  const props = defineProps({
    /** The heading of the pop-up. */
    title: { type: String, required: true },
    /** What is being shared, such as "Mass readings for Friday 25 December". */
    description: { type: String, required: true },
    url: { type: String, required: true },
  });

  const isOpen = ref(false);

  // Messages hold only what is shared and its link. The link preview shows the rest.
  const targets = computed(() => {
    const text = encodeURIComponent(props.description);
    const url = encodeURIComponent(props.url);
    const message = encodeURIComponent(`${props.description}\n${props.url}`);

    return [
      {
        name: 'WhatsApp',
        color: 'success',
        icon: mdiWhatsapp,
        href: `https://wa.me/?text=${message}`,
      },
      {
        name: 'Facebook',
        color: 'blue',
        icon: mdiFacebook,
        href: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
      },
      {
        name: 'X',
        color: 'black',
        icon: X_ICON,
        href: `https://x.com/intent/post?text=${text}&url=${url}`,
      },
      {
        name: 'Email',
        color: 'red',
        icon: mdiEmailOutline,
        href: `mailto:?subject=${text}&body=${message}`,
      },
    ];
  });

  /**
   * Phones have their own share menu, with the apps that people use. On
   * computers that menu rarely has them, so those get our pop-up.
   */
  async function share() {
    if (navigator.share && window.matchMedia('(pointer: coarse)').matches) {
      try {
        await navigator.share({ title: props.title, text: props.description, url: props.url });
        return;
      } catch (error) {
        // The visitor closed the menu.
        if (error.name === 'AbortError') {
          return;
        }
      }
    }

    isOpen.value = true;
  }

  async function copyLink() {
    try {
      await navigator.clipboard.writeText(props.url);
      notify.success('Link copied');
    } catch {
      notify.error('We couldn’t copy the link. Please select it and copy it yourself.');
    }
  }
</script>

<template>
  <v-btn color="primary" :prepend-icon="mdiShareVariantOutline" variant="tonal" @click="share">
    Share
  </v-btn>

  <v-dialog v-model="isOpen" max-width="360">
    <v-card rounded="lg">
      <v-card-title class="tw:flex! tw:items-center tw:justify-between tw:gap-2 tw:pb-0!">
        <span class="tw:text-base tw:font-medium">{{ title }}</span>
        <v-btn
          aria-label="Close"
          density="comfortable"
          :icon="mdiClose"
          size="small"
          variant="text"
          @click="isOpen = false"
        />
      </v-card-title>

      <v-card-text class="tw:space-y-3 tw:px-4! tw:pt-2!">
        <p class="tw:text-sm tw:text-gray-600">{{ description }}</p>

        <v-text-field
          aria-label="Link"
          density="compact"
          hide-details
          :model-value="url"
          readonly
          variant="outlined"
          @focus="$event.target.select()"
        >
          <template #append-inner>
            <v-btn
              aria-label="Copy link"
              density="comfortable"
              :icon="mdiContentCopy"
              size="small"
              title="Copy link"
              variant="text"
              @click="copyLink"
            />
          </template>
        </v-text-field>

        <div class="tw:flex tw:justify-center tw:gap-3">
          <v-btn
            v-for="target in targets"
            :key="target.name"
            :aria-label="`Share on ${target.name}`"
            :color="target.color"
            :href="target.href"
            :icon="target.icon"
            rel="noopener"
            size="small"
            target="_blank"
            :title="target.name"
          />
        </div>
      </v-card-text>
    </v-card>
  </v-dialog>
</template>
