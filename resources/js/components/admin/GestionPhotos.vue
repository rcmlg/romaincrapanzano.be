<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ImagePlus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import { useAdmin } from '@/composables/useAdmin';

export type PhotoAdmin = {
    id: number;
    url: string;
    alt: string;
    largeur: number | null;
    hauteur: number | null;
};

const props = defineProps<{
    projetId: number;
    photos: PhotoAdmin[];
    modifiable: boolean;
}>();

const { url } = useAdmin();

const envoi = ref(false);
const progression = ref<number | null>(null);
const erreur = ref<string | null>(null);
const champFichiers = ref<HTMLInputElement | null>(null);
const survol = ref(false);

const base = () => `admin/projets/${props.projetId}/photos`;

function envoyer(fichiers: FileList | null) {
    if (!fichiers?.length) {
        return;
    }

    erreur.value = null;
    router.post(
        url(base()),
        { photos: Array.from(fichiers) },
        {
            forceFormData: true,
            preserveScroll: true,
            preserveState: true,
            onStart: () => (envoi.value = true),
            onProgress: (p) => (progression.value = p?.percentage ?? null),
            onError: (e) =>
                (erreur.value = Object.values(e)[0] ?? 'Envoi impossible.'),
            onFinish: () => {
                envoi.value = false;
                progression.value = null;

                if (champFichiers.value) {
                    champFichiers.value.value = '';
                }
            },
        },
    );
}

function deposer(e: DragEvent) {
    survol.value = false;
    envoyer(e.dataTransfer?.files ?? null);
}

function decrire(photo: PhotoAdmin, alt: string) {
    router.patch(
        url(`${base()}/${photo.id}`),
        { alt },
        { preserveScroll: true, preserveState: true },
    );
}

function deplacer(index: number, sens: -1 | 1) {
    const ids = props.photos.map((p) => p.id);
    const cible = index + sens;
    [ids[index], ids[cible]] = [ids[cible], ids[index]];
    router.post(
        url(`${base()}/ordre`),
        { ordre: ids },
        { preserveScroll: true, preserveState: true },
    );
}

function supprimer(photo: PhotoAdmin) {
    if (confirm('Supprimer cette image ?')) {
        router.delete(url(`${base()}/${photo.id}`), {
            preserveScroll: true,
            preserveState: true,
        });
    }
}
</script>

<template>
    <div>
        <label
            v-if="modifiable"
            :class="[
                'flex cursor-pointer flex-col items-center justify-center gap-2 border-2 border-dashed px-4 py-8 text-center transition-colors focus-within:border-ink',
                survol
                    ? 'border-ink bg-jaune/20'
                    : 'border-gris-300 hover:border-ink',
            ]"
            @dragover.prevent="survol = true"
            @dragleave="survol = false"
            @drop.prevent="deposer"
        >
            <ImagePlus class="size-6" />
            <span class="text-sm font-semibold">
                {{
                    envoi
                        ? `Envoi… ${progression ?? 0} %`
                        : 'Ajouter des images'
                }}
            </span>
            <span class="text-xs text-gris-600">
                Glisse-les ici ou clique. JPG, PNG ou WebP, 20 Mo max. Elles
                sont compressées automatiquement.
            </span>
            <input
                ref="champFichiers"
                type="file"
                accept="image/jpeg,image/png,image/webp"
                multiple
                class="sr-only"
                :disabled="envoi"
                @change="envoyer(($event.target as HTMLInputElement).files)"
            />
        </label>
        <p v-if="erreur" class="mt-2 text-xs font-medium text-rouge">
            {{ erreur }}
        </p>

        <ul v-if="photos.length" class="mt-4 space-y-3">
            <li
                v-for="(p, i) in photos"
                :key="p.id"
                class="flex gap-3 border border-gris-200 p-2"
            >
                <img
                    :src="p.url"
                    :alt="p.alt"
                    class="size-24 shrink-0 bg-gris-100 object-cover"
                    loading="lazy"
                />
                <div class="min-w-0 flex-1 space-y-2">
                    <span
                        v-if="i === 0"
                        class="inline-block bg-jaune px-1.5 py-0.5 text-[10px] font-semibold uppercase"
                        >Couverture</span
                    >
                    <input
                        :value="p.alt"
                        class="champ h-9"
                        placeholder="Description (accessibilité)"
                        :disabled="!modifiable"
                        aria-label="Description de l'image"
                        @change="
                            decrire(
                                p,
                                ($event.target as HTMLInputElement).value,
                            )
                        "
                    />
                    <p class="text-[11px] text-gris-600">
                        {{ p.largeur }} × {{ p.hauteur }} px
                    </p>
                </div>
                <div v-if="modifiable" class="flex flex-col gap-1">
                    <button
                        type="button"
                        class="bouton-contour h-8 px-2"
                        :disabled="i === 0"
                        aria-label="Monter"
                        @click="deplacer(i, -1)"
                    >
                        <ArrowUp class="size-3.5" />
                    </button>
                    <button
                        type="button"
                        class="bouton-contour h-8 px-2"
                        :disabled="i === photos.length - 1"
                        aria-label="Descendre"
                        @click="deplacer(i, 1)"
                    >
                        <ArrowDown class="size-3.5" />
                    </button>
                    <button
                        type="button"
                        class="bouton-danger h-8 px-2"
                        aria-label="Supprimer"
                        @click="supprimer(p)"
                    >
                        <Trash2 class="size-3.5" />
                    </button>
                </div>
            </li>
        </ul>
        <p v-else class="mt-3 text-xs text-gris-600">
            Pas encore d'image : le site affiche le pictogramme du secteur.
        </p>
    </div>
</template>
