<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import Badge from '@/components/site/Badge.vue';
import Jauge from '@/components/site/Jauge.vue';
import Photo from '@/components/site/Photo.vue';
import { useSite } from '@/composables/useSite';
import type { ProjetCarte } from '@/types/site';

defineProps<{ projet: ProjetCarte }>();

const { t, stade } = useSite();
</script>

<template>
    <Link :href="projet.url" class="group flex flex-col">
        <div class="relative">
            <Photo
                :photo="projet.photos[0]"
                :alt="projet.nom"
                :mention="false"
                entiere
                class="aspect-[16/10]"
            >
                <div class="absolute top-3 left-3 flex flex-wrap gap-1.5">
                    <Badge>{{ t(`secteurs.${projet.secteur}`) }}</Badge>
                    <Badge v-if="projet.etat !== 'actif'" variante="gris">
                        {{ t(`etats.${projet.etat}`) }}
                    </Badge>
                    <Badge v-if="projet.brouillon" variante="jaune">
                        {{ t('apercu.brouillon') }}
                    </Badge>
                </div>
            </Photo>
            <span
                class="absolute right-3 bottom-0 flex translate-y-1/2 rounded-full bg-white p-1.5"
            >
                <Jauge :niveau="projet.avancement" taille="md" />
            </span>
        </div>

        <div class="pt-4 pr-16">
            <p class="truncate surtitre text-gris-500">
                {{
                    projet.client
                        ? t('commun.pour_client', { client: projet.client })
                        : t(`categories.${projet.categorie}`)
                }}
            </p>
            <h3
                class="mt-1.5 text-base titre decoration-2 underline-offset-4 group-hover:underline"
            >
                {{ projet.nom }}
            </h3>
        </div>
        <p class="mt-2 line-clamp-3 text-sm text-gris-600">
            {{ projet.accroche }}
        </p>
        <p
            class="mt-auto pt-3 text-[11px] font-semibold tracking-[0.12em] uppercase"
            aria-hidden="true"
        >
            {{ stade(projet.avancement)?.libelle }}
        </p>
    </Link>
</template>
