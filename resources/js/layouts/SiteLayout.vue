<script setup lang="ts">
import { watch } from 'vue';
import BandeauApercu from '@/components/site/BandeauApercu.vue';
import SiteFooter from '@/components/site/SiteFooter.vue';
import SiteHeader from '@/components/site/SiteHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import { useSite } from '@/composables/useSite';

const { t, locale } = useSite();

watch(locale, (l) => (document.documentElement.lang = l), {
    immediate: typeof document !== 'undefined',
});
</script>

<template>
    <div class="flex min-h-svh flex-col bg-white font-sans text-ink">
        <a
            href="#contenu"
            class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-jaune focus:px-4 focus:py-2 focus:text-sm focus:font-semibold"
        >
            {{ t('nav.aller_contenu') }}
        </a>
        <SiteHeader />
        <main id="contenu" class="flex-1">
            <slot />
        </main>
        <SiteFooter />
        <BandeauApercu />
        <Toaster position="bottom-center" />
    </div>
</template>
