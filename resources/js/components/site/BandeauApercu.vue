<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import { useSite } from '@/composables/useSite';

const page = usePage();
const { t } = useSite();

function quitter() {
    router.delete(`${page.props.racine}/admin/apercu`);
}
</script>

<template>
    <div
        v-if="page.props.apercu"
        role="status"
        class="sticky bottom-0 z-40 flex flex-wrap items-center justify-center gap-x-4 gap-y-2 border-t-2 border-ink bg-jaune px-4 py-2.5 text-sm font-medium text-ink"
    >
        <span class="flex items-center gap-2">
            <Eye class="size-4 shrink-0" aria-hidden="true" />
            {{ t('apercu.texte') }}
        </span>
        <button
            type="button"
            class="font-semibold underline underline-offset-4"
            @click="quitter"
        >
            {{ t('apercu.quitter') }}
        </button>
    </div>
</template>
