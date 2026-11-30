<script setup lang="ts">
import { ref } from 'vue';
import Photo from '@/components/site/Photo.vue';
import { useSite } from '@/composables/useSite';
import type { PhotoProjet } from '@/types/site';

const props = defineProps<{
    photos: PhotoProjet[];
    alt: string;
}>();

const { t } = useSite();
const active = ref(0);
</script>

<template>
    <div>
        <Photo
            :photo="props.photos[active]"
            :alt="alt"
            entiere
            class="aspect-[16/10]"
        />
        <ul v-if="photos.length > 1" class="mt-2 grid grid-cols-4 gap-2">
            <li v-for="(p, i) in photos" :key="i">
                <button
                    type="button"
                    :class="[
                        'block w-full outline-offset-2',
                        i === active
                            ? 'outline-2 outline-ink'
                            : 'opacity-70 hover:opacity-100',
                    ]"
                    :aria-label="
                        t('projet.photo', { n: i + 1, total: photos.length })
                    "
                    :aria-pressed="i === active"
                    @click="active = i"
                >
                    <Photo
                        :photo="p"
                        :mention="false"
                        entiere
                        class="aspect-[16/10]"
                    />
                </button>
            </li>
        </ul>
    </div>
</template>
