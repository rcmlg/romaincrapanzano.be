<script setup lang="ts">
import { computed, useId } from 'vue';
import { useSite } from '@/composables/useSite';

type Taille = 'xl' | 'lg' | 'md' | 'sm' | 'xs' | 'libre';

const props = withDefaults(
    defineProps<{
        niveau: number;
        taille?: Taille;
        forme?: 'logo' | 'arc';
        monochrome?: boolean;
        surNoir?: boolean;
        label?: string;
    }>(),
    { taille: 'md', monochrome: false, surNoir: false },
);

const { t, stade, jauge } = useSite();

const id = useId();
const forme = computed(
    () => props.forme ?? (props.taille === 'xs' ? 'arc' : 'logo'),
);
const niveau = computed(() =>
    Math.max(0, Math.min(jauge.value.max, Math.round(props.niveau))),
);

const NOIR = '#141414';
const ACCENTS = [NOIR, '#FDDA24', '#EF3340'];

const encre = computed(() => (props.surNoir ? '#FFFFFF' : NOIR));
const vide = computed(() => (props.surNoir ? '#3D3D3D' : '#E4E4E4'));

const SEGMENTS = [
    'M202.85,419.58 A172.0,172.0 0 0 1 124.24,366.56',
    'M314.83,417.63 A172.0,172.0 0 0 1 220.24,424.24',
    'M401.86,347.15 A172.0,172.0 0 0 1 331.40,410.59',
];

const segments = computed(() =>
    SEGMENTS.map((d, i) => ({
        d,
        couleur: props.monochrome || i === 0 ? encre.value : ACCENTS[i],
        rempli: i < niveau.value,
        delai: `${(i < niveau.value ? i : SEGMENTS.length - 1 - i) * 140}ms`,
    })),
);

const tailles: Record<'logo' | 'arc', Record<Taille, string>> = {
    logo: {
        xl: 'size-32 sm:size-40',
        lg: 'size-20',
        md: 'size-12',
        sm: 'size-9',
        xs: 'size-6',
        libre: '',
    },
    arc: {
        xl: 'w-40',
        lg: 'w-28',
        md: 'w-20',
        sm: 'w-16',
        xs: 'w-12',
        libre: '',
    },
};

const accessible = computed(
    () =>
        props.label ??
        `${t('commun.avancement')} : ${stade(niveau.value)?.libelle} (${t('commun.niveau_sur', { niveau: niveau.value, max: jauge.value.max })})`,
);
</script>

<template>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        :viewBox="forme === 'logo' ? '56 56 400 400' : '96 326 336 136'"
        :class="['shrink-0', tailles[forme][taille]]"
        role="img"
        :aria-label="accessible"
    >
        <template v-if="forme === 'logo'">
            <defs>
                <clipPath :id="`disque-${id}`">
                    <circle cx="256" cy="256" r="200" />
                </clipPath>
                <mask
                    :id="`coupe-${id}`"
                    maskUnits="userSpaceOnUse"
                    x="0"
                    y="0"
                    width="512"
                    height="512"
                >
                    <rect width="512" height="512" fill="#fff" />
                    <path
                        d="M120.46,361.89 A172.0,172.0 0 1 1 407.87,175.25"
                        stroke="#000"
                        stroke-width="84"
                        fill="none"
                    />
                    <path
                        d="M214.39,422.89 A172.0,172.0 0 0 1 116.85,357.10"
                        stroke="#000"
                        stroke-width="84"
                        fill="none"
                    />
                    <path
                        d="M325.96,413.13 A172.0,172.0 0 0 1 208.59,421.34"
                        stroke="#000"
                        stroke-width="84"
                        fill="none"
                    />
                    <path
                        d="M407.87,336.75 A172.0,172.0 0 0 1 320.43,415.48"
                        stroke="#000"
                        stroke-width="84"
                        fill="none"
                    />
                </mask>
            </defs>
            <g :clip-path="`url(#disque-${id})`">
                <path
                    d="M172.00,430.00 L172.00,158.00 L316.00,262.00 L460.00,158.00 L460.00,430.00 L404.00,430.00 L404.00,267.52 L316.00,331.08 L228.00,267.52 L228.00,430.00 Z"
                    :fill="encre"
                    :mask="`url(#coupe-${id})`"
                />
            </g>
            <path
                d="M113.41,352.18 A172.0,172.0 0 1 1 401.86,164.85"
                :stroke="encre"
                stroke-width="56"
                fill="none"
            />
        </template>
        <template v-for="(s, i) in segments" :key="i">
            <path :d="s.d" :stroke="vide" stroke-width="56" fill="none" />
            <path
                :d="s.d"
                :stroke="s.couleur"
                stroke-width="56"
                fill="none"
                pathLength="1"
                stroke-dasharray="1 1"
                class="jauge-segment"
                :style="{
                    strokeDashoffset: s.rempli ? 0 : -1,
                    transitionDelay: s.delai,
                }"
            />
        </template>
    </svg>
</template>
