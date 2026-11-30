<script setup lang="ts">
import { computed } from 'vue';

const props = defineProps<{
    image: string;
    dimensions: [number, number];
    zone: [number, number, number, number];
    marge: number;
    alt: string;
}>();

const cadre = computed(() => {
    const [x, y, l, h] = props.zone;
    const m = props.marge;

    return { x: x - m, y: y - m, l: l + 2 * m, h: h + 2 * m };
});

const vue = computed(() => {
    const { x, y, l, h } = cadre.value;

    return `${x - 2} ${y - 2} ${l + 4} ${h + 4}`;
});

const reperes = computed(() => {
    const [x, y, l, h] = props.zone;
    const m = props.marge / 2;

    return [
        [x - m, y - m],
        [x + l + m, y - m],
        [x - m, y + h + m],
        [x + l + m, y + h + m],
    ];
});
</script>

<template>
    <div
        class="flex min-h-72 items-center justify-center bg-gris-50 p-6 sm:p-10"
    >
        <svg
            :viewBox="vue"
            role="img"
            :aria-label="alt"
            class="max-h-72 w-full"
        >
            <rect
                :x="cadre.x"
                :y="cadre.y"
                :width="cadre.l"
                :height="cadre.h"
                fill="#FDDA24"
                fill-opacity="0.35"
                stroke="#141414"
                stroke-dasharray="8 6"
                vector-effect="non-scaling-stroke"
            />
            <rect
                :x="zone[0]"
                :y="zone[1]"
                :width="zone[2]"
                :height="zone[3]"
                fill="#FFFFFF"
                stroke="#141414"
                vector-effect="non-scaling-stroke"
            />
            <image
                :href="image"
                x="0"
                y="0"
                :width="dimensions[0]"
                :height="dimensions[1]"
            />
            <text
                v-for="([x, y], i) in reperes"
                :key="i"
                :x="x"
                :y="y"
                :font-size="marge * 0.5"
                font-weight="600"
                fill="#141414"
                text-anchor="middle"
                dominant-baseline="central"
            >
                X
            </text>
        </svg>
    </div>
</template>
