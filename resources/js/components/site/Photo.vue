<script setup lang="ts">
import {
    BriefcaseBusiness,
    Bus,
    Code,
    Gamepad2,
    House,
    Landmark,
    Leaf,
    PartyPopper,
    Shapes,
} from '@lucide/vue';
import { computed } from 'vue';
import { useSite } from '@/composables/useSite';
import type { PhotoProjet } from '@/types/site';

const props = withDefaults(
    defineProps<{
        photo?: PhotoProjet | null;
        alt?: string;
        mention?: boolean;
        entiere?: boolean;
    }>(),
    { photo: null, alt: '', mention: true, entiere: false },
);

const { t } = useSite();

const icones = {
    emploi: BriefcaseBusiness,
    evenementiel: PartyPopper,
    alimentation: Leaf,
    immobilier: House,
    mobilite: Bus,
    jeu_video: Gamepad2,
    citoyen: Landmark,
    numerique: Code,
    autre: Shapes,
} as const;

const icone = computed(
    () => icones[props.photo?.icone as keyof typeof icones] ?? Shapes,
);

const disque = computed(
    () =>
        ({
            gris: 'bg-gris-200',
            jaune: 'bg-jaune',
            rouge: 'bg-rouge',
            ink: 'bg-ink',
        })[props.photo?.teinte ?? 'gris'],
);
</script>

<template>
    <div class="relative overflow-hidden bg-gris-100">
        <img
            v-if="photo?.src"
            :src="photo.src"
            :alt="photo.alt ?? alt"
            :class="[
                'absolute inset-0 size-full',
                entiere ? 'object-contain' : 'object-cover',
            ]"
            loading="lazy"
        />
        <template v-else>
            <div
                :class="[
                    'absolute -top-[30%] -right-[18%] aspect-square w-[62%] rounded-full',
                    disque,
                ]"
                aria-hidden="true"
            />
            <div
                class="absolute -bottom-[22%] -left-[12%] aspect-square w-[38%] rounded-full border-[10px] border-gris-200"
                aria-hidden="true"
            />
            <component
                :is="icone"
                class="absolute top-1/2 left-1/2 size-[26%] max-h-24 max-w-24 -translate-x-1/2 -translate-y-1/2 text-ink"
                :stroke-width="1.5"
                aria-hidden="true"
            />
            <span
                v-if="mention"
                class="absolute bottom-2.5 left-3 text-[10px] font-medium tracking-[0.14em] text-gris-600 uppercase"
            >
                {{ t('commun.photo_a_venir') }}
            </span>
        </template>
        <slot />
    </div>
</template>
