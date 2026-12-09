<script setup>
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head } from "@inertiajs/vue3";
import { computed, ref } from "vue";

const links = [
    {
        title: "Manual Book Web Monitoring JOB DTA SPI",
        description:
            "Panduan penggunaan web monitoring untuk JOB DTA SPI.",
        url: "https://docs.google.com/document/d/1PzPJ69_VR4nbPyzIaEqUKuR96lGhQc1afhHbXKI3kIs/edit?usp=sharing",
    },
    {
        title: "Web Monitoring JOB DTA SPI",
        description: "Buka aplikasi Web Monitoring JOB DTA SPI.",
        url: "http://172.31.166.132:8069/login",
    },
    {
        title: "LINK INPUT HASIL MONTH END",
        description: "Spreadsheet untuk mengisi hasil proses Month End.",
        url: "https://docs.google.com/spreadsheets/d/1DM2pjNO0ouoBo7gacVsiH0w8n2xdNK8GKAb2VjafPWE/edit?hl=id&gid=1529837203#gid=1529837203",
    },
    {
        title: "FAQ",
        description: "Dokumen tanya jawab untuk panduan operasional.",
        url: "https://docs.google.com/document/d/13ZZkWwr9MclJcDmzPZrWuYHhhmRTH7wXemeFJXATDQE/edit?tab=t.hg2l7zsyz6pz",
    },
    {
        title: "SALDO SPI",
        description: "Dokumen panduan dan informasi terkait saldo SPI.",
        url: "https://docs.google.com/document/d/1o6kyjRk8ixYmeZ1SEoOvqMdqlNZpBwfw82EcjxExWao/edit?tab=t.0",
    },
    {
        title: "CONTOH BA SELISIH",
        description: "Contoh berita acara untuk pencatatan selisih.",
        url: "https://docs.google.com/document/d/1SpjBN1QDY0Xjm04G16kZX6GKg5r6jvkQ/edit",
    },
];

const searchQuery = ref("");
const isListVisible = ref(true);
const filteredLinks = computed(() => {
    const query = searchQuery.value.trim().toLocaleLowerCase("id-ID");

    if (!query) {
        return links;
    }

    return links.filter((link) =>
        `${link.title} ${link.description} ${link.url}`
            .toLocaleLowerCase("id-ID")
            .includes(query),
    );
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Manual Book · LINK HO" />

        <main class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
            <nav
                aria-label="Breadcrumb"
                class="text-sm text-gray-500 dark:text-gray-400"
            >
                <span>Manual Book</span>
                <span class="px-2">/</span>
                <span class="font-semibold text-indigo-700 dark:text-cyan-300">
                    LINK HO
                </span>
            </nav>

            <header
                class="rounded-2xl bg-gradient-to-r from-indigo-800 via-indigo-700 to-cyan-700 p-6 text-white shadow-lg sm:p-8"
            >
                <p
                    class="text-sm font-semibold uppercase tracking-wider text-cyan-100"
                >
                    Manual Book
                </p>
                <h1 class="mt-2 text-3xl font-bold">LINK HO</h1>
                <p class="mt-3 max-w-3xl text-sm leading-6 text-indigo-50 sm:text-base">
                    Kumpulan tautan kerja HO beserta keterangan singkat. Cari
                    berdasarkan nama, keterangan, atau alamat tautan.
                </p>
            </header>

            <section
                aria-label="Daftar tautan HO"
                class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6"
            >
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
                >
                    <label class="min-w-0 flex-1">
                        <span
                            class="mb-2 block text-sm font-semibold text-gray-700 dark:text-gray-200"
                        >
                            Cari tautan
                        </span>
                        <input
                            v-model="searchQuery"
                            type="search"
                            placeholder="Cari nama, keterangan, atau URL..."
                            class="min-h-11 w-full rounded-xl border border-gray-300 bg-white px-4 text-sm text-gray-900 placeholder:text-gray-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </label>

                    <button
                        type="button"
                        :aria-expanded="isListVisible"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-indigo-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:bg-cyan-700 dark:hover:bg-cyan-600"
                        @click="isListVisible = !isListVisible"
                    >
                        <span>
                            {{
                                isListVisible
                                    ? "Sembunyikan daftar"
                                    : "Tampilkan daftar"
                            }}
                        </span>
                        <span aria-hidden="true">
                            {{ isListVisible ? "⌃" : "⌄" }}
                        </span>
                    </button>
                </div>

                <p
                    class="mt-4 text-sm text-gray-500 dark:text-gray-400"
                    aria-live="polite"
                >
                    Menampilkan {{ filteredLinks.length }} dari
                    {{ links.length }} tautan
                </p>

                <div v-if="isListVisible" class="mt-5">
                    <div
                        v-if="filteredLinks.length"
                        class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="link in filteredLinks"
                            :key="link.url"
                            class="flex h-full flex-col justify-between rounded-2xl border border-gray-200 bg-gray-50 p-5 transition hover:border-indigo-300 hover:shadow-md dark:border-gray-700 dark:bg-gray-800/70 dark:hover:border-cyan-700"
                        >
                            <div>
                                <h2
                                    class="font-semibold leading-6 text-gray-900 dark:text-white"
                                >
                                    {{ link.title }}
                                </h2>
                                <p
                                    class="mt-2 text-sm leading-6 text-gray-600 dark:text-gray-300"
                                >
                                    {{ link.description }}
                                </p>
                            </div>

                            <div class="mt-5 border-t border-gray-200 pt-4 dark:border-gray-700">
                                <p
                                    class="break-all text-xs leading-5 text-gray-500 dark:text-gray-400"
                                >
                                    {{ link.url }}
                                </p>
                                <a
                                    :href="link.url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-4 inline-flex min-h-10 w-full items-center justify-between rounded-lg bg-indigo-100 px-4 py-2 text-sm font-semibold text-indigo-800 transition hover:bg-indigo-200 dark:bg-gray-700 dark:text-cyan-200 dark:hover:bg-gray-600"
                                >
                                    <span>Buka tautan</span>
                                    <span aria-hidden="true">↗</span>
                                </a>
                            </div>
                        </article>
                    </div>

                    <p
                        v-else
                        class="rounded-xl border border-dashed border-gray-300 px-4 py-10 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400"
                    >
                        Tidak ada tautan yang cocok dengan pencarian.
                    </p>
                </div>
            </section>
        </main>
    </AuthenticatedLayout>
</template>
