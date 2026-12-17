<script setup lang="ts">
import { Star } from '@lucide/vue';
import type { ChampFormulaire, Reponses } from '@/types/recrutement';

const props = defineProps<{
    champs: ChampFormulaire[];
    erreurs?: Record<string, string | undefined>;
    textes: {
        choisir: string;
        oui: string;
        non: string;
        facultatif: string;
        note: (n: number) => string;
    };
    desactive?: boolean;
}>();

const reponses = defineModel<Reponses>({ required: true });

function erreur(id: string): string | undefined {
    const e = props.erreurs ?? {};

    return (
        e[`reponses.${id}`] ??
        Object.entries(e).find(([k]) => k.startsWith(`reponses.${id}.`))?.[1]
    );
}

function texte(id: string): string {
    const v = reponses.value[id];

    return typeof v === 'string' || typeof v === 'number' ? String(v) : '';
}

function cases(id: string): string[] {
    const v = reponses.value[id];

    return Array.isArray(v) ? (v as string[]) : [];
}

function basculer(id: string, valeur: string, coche: boolean) {
    const actuelles = cases(id).filter((v) => v !== valeur);
    reponses.value[id] = coche ? [...actuelles, valeur] : actuelles;
}

const champHtml: Record<string, string> = {
    texte: 'text',
    email: 'email',
    nombre: 'number',
    url: 'url',
    date: 'date',
};
</script>

<template>
    <div class="grid gap-x-4 gap-y-6 sm:grid-cols-2">
        <template v-for="c in champs" :key="c.id">
            <h3
                v-if="c.type === 'titre'"
                class="pt-2 text-lg titre sm:col-span-2"
            >
                {{ c.libelle }}
            </h3>
            <p
                v-else-if="c.type === 'paragraphe'"
                class="leading-relaxed whitespace-pre-line text-gris-700 sm:col-span-2"
            >
                {{ c.libelle }}
            </p>
            <div v-else :class="c.largeur === 'demi' ? '' : 'sm:col-span-2'">
                <component
                    :is="
                        ['choix', 'cases', 'note', 'oui_non'].includes(c.type)
                            ? 'fieldset'
                            : 'div'
                    "
                >
                    <component
                        :is="
                            ['choix', 'cases', 'note', 'oui_non'].includes(
                                c.type,
                            )
                                ? 'legend'
                                : 'label'
                        "
                        :for="
                            ['choix', 'cases', 'note', 'oui_non'].includes(
                                c.type,
                            )
                                ? undefined
                                : `champ-${c.id}`
                        "
                        class="mb-1.5 block text-sm font-semibold"
                    >
                        {{ c.libelle }}
                        <span
                            v-if="c.obligatoire"
                            class="text-rouge"
                            aria-hidden="true"
                            >*</span
                        >
                        <span v-else class="font-normal text-gris-500"
                            >({{ textes.facultatif }})</span
                        >
                    </component>
                    <p
                        v-if="c.aide"
                        class="mb-2 text-xs leading-relaxed text-gris-600"
                    >
                        {{ c.aide }}
                    </p>

                    <textarea
                        v-if="c.type === 'zone'"
                        :id="`champ-${c.id}`"
                        :value="texte(c.id)"
                        rows="5"
                        class="champ"
                        :placeholder="c.indication ?? undefined"
                        :required="c.obligatoire"
                        :maxlength="c.max ?? 10000"
                        :disabled="desactive"
                        :aria-invalid="!!erreur(c.id)"
                        @input="
                            reponses[c.id] = (
                                $event.target as HTMLTextAreaElement
                            ).value
                        "
                    />
                    <select
                        v-else-if="c.type === 'liste'"
                        :id="`champ-${c.id}`"
                        v-model="reponses[c.id]"
                        class="champ"
                        :required="c.obligatoire"
                        :disabled="desactive"
                        :aria-invalid="!!erreur(c.id)"
                    >
                        <option :value="undefined" disabled>
                            {{ textes.choisir }}
                        </option>
                        <option
                            v-for="o in c.options"
                            :key="o.valeur"
                            :value="o.valeur"
                        >
                            {{ o.libelle }}
                        </option>
                    </select>
                    <div v-else-if="c.type === 'choix'" class="space-y-2">
                        <label
                            v-for="o in c.options"
                            :key="o.valeur"
                            class="flex cursor-pointer items-start gap-3 border border-gris-200 px-3 py-2.5 text-sm hover:border-ink has-checked:border-ink has-checked:bg-gris-50"
                        >
                            <input
                                v-model="reponses[c.id]"
                                type="radio"
                                :name="`champ-${c.id}`"
                                :value="o.valeur"
                                class="mt-0.5 accent-ink"
                                :disabled="desactive"
                            />
                            {{ o.libelle }}
                        </label>
                    </div>
                    <div v-else-if="c.type === 'cases'" class="space-y-2">
                        <label
                            v-for="o in c.options"
                            :key="o.valeur"
                            class="flex cursor-pointer items-start gap-3 border border-gris-200 px-3 py-2.5 text-sm hover:border-ink has-checked:border-ink has-checked:bg-gris-50"
                        >
                            <input
                                type="checkbox"
                                :checked="cases(c.id).includes(o.valeur)"
                                class="mt-0.5 accent-ink"
                                :disabled="desactive"
                                @change="
                                    basculer(
                                        c.id,
                                        o.valeur,
                                        ($event.target as HTMLInputElement)
                                            .checked,
                                    )
                                "
                            />
                            {{ o.libelle }}
                        </label>
                    </div>
                    <div v-else-if="c.type === 'oui_non'" class="flex gap-2">
                        <label
                            v-for="choix in [
                                { valeur: true, libelle: textes.oui },
                                { valeur: false, libelle: textes.non },
                            ]"
                            :key="String(choix.valeur)"
                            class="flex h-11 min-w-24 cursor-pointer items-center justify-center gap-2 border border-gris-300 px-4 text-sm font-semibold hover:border-ink has-checked:border-ink has-checked:bg-ink has-checked:text-white"
                        >
                            <input
                                v-model="reponses[c.id]"
                                type="radio"
                                :name="`champ-${c.id}`"
                                :value="choix.valeur"
                                class="sr-only"
                                :disabled="desactive"
                            />
                            {{ choix.libelle }}
                        </label>
                    </div>
                    <div v-else-if="c.type === 'note'" class="flex gap-1">
                        <label
                            v-for="n in 5"
                            :key="n"
                            class="cursor-pointer p-1"
                            :title="textes.note(n)"
                        >
                            <input
                                v-model="reponses[c.id]"
                                type="radio"
                                :name="`champ-${c.id}`"
                                :value="n"
                                class="peer sr-only"
                                :disabled="desactive"
                            />
                            <span class="sr-only">{{ textes.note(n) }}</span>
                            <Star
                                :class="[
                                    'size-7 transition-colors peer-focus-visible:outline-2 peer-focus-visible:outline-ink',
                                    Number(reponses[c.id] ?? 0) >= n
                                        ? 'fill-jaune text-ink'
                                        : 'text-gris-400',
                                ]"
                                aria-hidden="true"
                            />
                        </label>
                    </div>
                    <input
                        v-else
                        :id="`champ-${c.id}`"
                        v-model="reponses[c.id]"
                        :type="champHtml[c.type] ?? 'text'"
                        class="champ"
                        :placeholder="c.indication ?? undefined"
                        :required="c.obligatoire"
                        :min="
                            c.type === 'nombre'
                                ? (c.min ?? undefined)
                                : undefined
                        "
                        :max="
                            c.type === 'nombre'
                                ? (c.max ?? undefined)
                                : undefined
                        "
                        :maxlength="
                            c.type === 'texte' ? (c.max ?? 255) : undefined
                        "
                        :disabled="desactive"
                        :aria-invalid="!!erreur(c.id)"
                    />

                    <p
                        v-if="erreur(c.id)"
                        class="mt-1 text-xs font-medium text-rouge"
                    >
                        {{ erreur(c.id) }}
                    </p>
                </component>
            </div>
        </template>
    </div>
</template>
