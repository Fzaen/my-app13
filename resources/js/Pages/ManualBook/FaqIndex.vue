<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head } from "@inertiajs/vue3";
import { computed, ref } from "vue";

const props = defineProps({
    manuals: {
        type: Array,
        required: true,
    },
});

const searchQuery = ref("");
const filteredManuals = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase("id-ID");

    if (!query) {
        return props.manuals;
    }

    return props.manuals.filter((manual) =>
        `${manual.title} ${manual.description} ${manual.files
            .map((file) => file.title)
            .join(" ")}`
            .toLocaleLowerCase("id-ID")
            .includes(query),
    );
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Manual Book · FAQ · Daftar Manual Book" />

        <main class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6 lg:p-8">
            <nav
                aria-label="Breadcrumb"
                class="text-sm text-gray-500 dark:text-gray-400"
            >
                <span>Manual Book</span>
                <span class="px-2">/</span>
                <span>FAQ</span>
                <span class="px-2">/</span>
                <span class="font-semibold text-indigo-700 dark:text-cyan-300">
                    Daftar Manual Book
                </span>
            </nav>

            <header
                class="rounded-2xl bg-gradient-to-r from-indigo-800 via-indigo-700 to-cyan-700 p-6 text-white shadow-lg sm:p-8"
            >
                <p
                    class="text-sm font-semibold uppercase tracking-wider text-cyan-100"
                >
                    Manual Book · FAQ
                </p>
                <h1 class="mt-2 text-3xl font-bold">Daftar Manual Book</h1>
                <p class="mt-3 max-w-3xl text-sm leading-6 text-indigo-50 sm:text-base">
                    Buka panduan langsung di browser atau unduh dokumennya untuk
                    dibaca nanti.
                </p>
            </header>

            <section
                aria-label="Cari manual book"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6"
            >
                <label class="block">
                    <span class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                        Cari manual book
                    </span>
                    <input
                        v-model="searchQuery"
                        type="search"
                        placeholder="Cari judul, keterangan, atau nama file..."
                        class="min-h-11 w-full rounded-xl border border-gray-300 bg-white px-4 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                </label>
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400" aria-live="polite">
                    Menampilkan {{ filteredManuals.length }} dari
                    {{ manuals.length }} manual
                </p>
            </section>

            <section
                aria-label="Daftar manual book"
                class="grid gap-4 md:grid-cols-2"
            >
                <article
                    v-for="manual in filteredManuals"
                    :key="manual.slug"
                    class="flex flex-col justify-between gap-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6"
                >
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ manual.title }}
                        </h2>
                        <p class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300">
                            {{ manual.description }}
                        </p>
                    </div>

                    <ul class="space-y-3">
                        <li
                            v-for="file in manual.files"
                            :key="file.slug"
                            class="flex flex-col gap-3 border-t border-gray-100 pt-3 dark:border-gray-800 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <span class="min-w-0 break-words text-sm text-gray-700 dark:text-gray-200">
                                {{ file.title }}
                            </span>
                            <div class="flex shrink-0 flex-wrap gap-2">
                                <a
                                    v-if="file.canPreview"
                                    :href="file.viewUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg bg-indigo-700 px-3 py-2 text-sm font-semibold text-white transition hover:bg-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:bg-cyan-700 dark:hover:bg-cyan-600"
                                >
                                    Buka
                                </a>
                                <a
                                    :href="file.downloadUrl"
                                    class="inline-flex min-h-10 items-center justify-center rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                                >
                                    Unduh
                                </a>
                            </div>
                        </li>
                    </ul>
                </article>

                <p
                    v-if="filteredManuals.length === 0"
                    class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center text-sm text-gray-600 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 md:col-span-2"
                >
                    Tidak ada manual book yang cocok dengan pencarian.
                </p>
            </section>
        </main>
    </AuthenticatedLayout>
</template>
