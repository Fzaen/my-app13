<script setup>
import { computed, ref, watch } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { copyTextToClipboard } from "@/clipboard";
import { filterAndSortTableRows } from "@/tableUtils";
import { Head, router } from "@inertiajs/vue3";

const props = defineProps({
    report: {
        type: String,
        required: true,
    },
    reportTitle: {
        type: String,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    secondaryTitle: {
        type: String,
        default: null,
    },
    secondaryRows: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

const activeTable = ref("main");
const search = ref("");
const sortKey = ref("");
const sortDirection = ref("asc");
const currentPage = ref(1);
const pageSize = ref(50);
const copyMessage = ref("");
const startDate = ref(props.filters.tglstart ?? "");
const endDate = ref(props.filters.tglend ?? "");
const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 20,
});
const numericColumnPattern =
    /qty|pcs|ctn|frac|frc|stock|saldo|lpp|plano|cost|rph|rupiah|total|amount|harga|sales|budget|sisa|mpp|nbh|soic|sel|dsi|saran|bisa|belum|jlh|avg|mm|order|realisasi|transit|retur|gross|ppn|dpp|poout|trnst|minus|jumlah/i;

const hasSecondaryTable = computed(() => Boolean(props.secondaryTitle));
const activeTableKey = computed(() =>
    activeTable.value === "secondary" ? "secondary" : "main",
);
const activeRows = computed(() =>
    activeTableKey.value === "secondary"
        ? props.secondaryRows
        : props.rows,
);
const columns = computed(() => Object.keys(activeRows.value[0] ?? {}));
const matchingRows = computed(() => {
    const term = search.value.trim().toLocaleLowerCase("id-ID");

    if (!term) {
        return activeRows.value;
    }

    return activeRows.value.filter((row) =>
        columns.value.some((column) => {
            const rawValue = String(row[column] ?? "").toLocaleLowerCase("id-ID");
            const formattedValue = String(
                cellValue(row[column], column),
            ).toLocaleLowerCase("id-ID");

            return rawValue.includes(term) || formattedValue.includes(term);
        }),
    );
});
const filteredRows = computed(() =>
    filterAndSortTableRows(matchingRows.value, "", {
        column: sortKey.value,
        direction: sortDirection.value,
    }),
);
const totalPages = computed(() =>
    Math.max(1, Math.ceil(filteredRows.value.length / pageSize.value)),
);
const pageRows = computed(() => {
    const start = (currentPage.value - 1) * pageSize.value;

    return filteredRows.value.slice(start, start + pageSize.value);
});
const isBudgetReport = computed(() => props.report === "budget-so");
const activeTitle = computed(() =>
    activeTableKey.value === "secondary"
        ? props.secondaryTitle
        : props.reportTitle,
);

watch([search, activeTableKey, pageSize], () => {
    currentPage.value = 1;
    copyMessage.value = "";
});

watch(activeTableKey, () => {
    sortKey.value = "";
    sortDirection.value = "asc";
});

watch(totalPages, (pages) => {
    if (currentPage.value > pages) {
        currentPage.value = pages;
    }
});

function columnLabel(column) {
    return column.replaceAll("_", " ").toLocaleUpperCase("id-ID");
}

function cellValue(value, column) {
    if (value === null || value === undefined || value === "") {
        return "-";
    }

    const number = Number(value);

    if (numericColumnPattern.test(column) && Number.isFinite(number)) {
        return numberFormatter.format(number);
    }

    return value;
}

function toggleSort(column) {
    if (sortKey.value === column) {
        sortDirection.value = sortDirection.value === "asc" ? "desc" : "asc";

        return;
    }

    sortKey.value = column;
    sortDirection.value = "asc";
}

function sortAria(column) {
    if (sortKey.value !== column) {
        return "none";
    }

    return sortDirection.value === "asc" ? "ascending" : "descending";
}

async function copyRows() {
    const header = columns.value.map(columnLabel).join("\t");
    const lines = filteredRows.value.map((row) =>
        columns.value
            .map((column) => String(cellValue(row[column], column)))
            .join("\t"),
    );

    try {
        await copyTextToClipboard([header, ...lines].join("\n"));
        copyMessage.value = `${filteredRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        if (!(error instanceof Error)) {
            throw error;
        }

        copyMessage.value = "Tabel gagal disalin. Silakan coba kembali.";
    }
}

function applyBudgetDateRange() {
    router.get(
        route("so.prasonas.report", { report: props.report }),
        {
            tglstart: startDate.value,
            tglend: endDate.value,
        },
        {
            preserveScroll: true,
            preserveState: true,
        },
    );
}
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`${reportTitle} · SO · PRASONAS`" />

        <main class="mx-auto max-w-[1900px] space-y-4 px-3 pb-8 pt-4 sm:px-6 lg:px-8">
            <header
                class="space-y-3 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-5"
            >
                <nav
                    aria-label="Breadcrumb"
                    class="text-xs font-medium text-gray-500 dark:text-gray-400"
                >
                    <span>SO</span>
                    <span aria-hidden="true" class="px-1">/</span>
                    <span>PRASONAS</span>
                    <span aria-hidden="true" class="px-1">/</span>
                    <span class="text-gray-800 dark:text-gray-100">{{ reportTitle }}</span>
                </nav>
                <h1 class="text-xl font-bold text-gray-900 dark:text-white sm:text-2xl">
                    {{ reportTitle }}
                </h1>
            </header>

            <section
                class="space-y-3 rounded-2xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-4"
            >
                <form
                    v-if="isBudgetReport"
                    class="flex flex-wrap items-end gap-3"
                    @submit.prevent="applyBudgetDateRange"
                >
                    <label class="flex min-w-36 flex-1 flex-col gap-1 text-sm font-medium text-gray-700 dark:text-gray-200">
                        Tanggal mulai
                        <input
                            v-model="startDate"
                            type="date"
                            required
                            class="min-h-11 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                        />
                    </label>
                    <label class="flex min-w-36 flex-1 flex-col gap-1 text-sm font-medium text-gray-700 dark:text-gray-200">
                        Tanggal akhir
                        <input
                            v-model="endDate"
                            type="date"
                            required
                            class="min-h-11 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                        />
                    </label>
                    <button
                        type="submit"
                        class="min-h-11 rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                    >
                        Tampilkan
                    </button>
                </form>

                <div
                    v-if="hasSecondaryTable"
                    class="flex flex-wrap gap-2"
                    role="group"
                    aria-label="Tabel laporan"
                >
                    <button
                        type="button"
                        :aria-pressed="activeTableKey === 'main'"
                        class="min-h-10 rounded-lg px-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="
                            activeTableKey === 'main'
                                ? 'bg-indigo-600 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'
                        "
                        @click="activeTable = 'main'"
                    >
                        {{ reportTitle }}
                    </button>
                    <button
                        type="button"
                        :aria-pressed="activeTableKey === 'secondary'"
                        class="min-h-10 rounded-lg px-3 text-sm font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                        :class="
                            activeTableKey === 'secondary'
                                ? 'bg-indigo-600 text-white'
                                : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'
                        "
                        @click="activeTable = 'secondary'"
                    >
                        {{ secondaryTitle }}
                    </button>
                </div>

                <div class="flex min-w-0 items-center gap-2">
                    <label class="sr-only" for="prasonas-search">
                        Cari {{ activeTitle }}
                    </label>
                    <input
                        id="prasonas-search"
                        v-model="search"
                        type="search"
                        :placeholder="`Cari di ${activeTitle}...`"
                        class="min-h-11 min-w-0 flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                    />
                    <button
                        type="button"
                        :disabled="filteredRows.length === 0"
                        class="min-h-11 shrink-0 rounded-lg border border-gray-300 px-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800 sm:px-3 sm:text-sm"
                        @click="copyRows"
                    >
                        Salin seluruh tabel
                    </button>
                </div>

                <p
                    class="text-xs text-gray-600 dark:text-gray-400"
                    role="status"
                    aria-live="polite"
                >
                    {{ copyMessage || `${filteredRows.length} baris ditemukan.` }}
                </p>

                <div
                    class="max-h-[70dvh] min-h-0 overflow-auto overscroll-contain rounded-lg border border-gray-200 touch-pan-x touch-pan-y dark:border-gray-700"
                >
                    <table
                        v-if="columns.length > 0 && filteredRows.length > 0"
                        class="w-max min-w-full border-collapse text-left text-xs text-gray-700 dark:text-gray-200 sm:text-sm"
                    >
                        <thead class="sticky top-0 z-10 bg-gray-100 dark:bg-slate-800">
                            <tr>
                                <th
                                    v-for="column in columns"
                                    :key="column"
                                    scope="col"
                                    :aria-sort="sortAria(column)"
                                    class="max-w-64 border-b border-gray-300 px-3 py-2 font-semibold dark:border-gray-600"
                                >
                                    <button
                                        type="button"
                                        class="min-h-8 whitespace-normal break-words text-left hover:text-indigo-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:hover:text-indigo-300"
                                        @click="toggleSort(column)"
                                    >
                                        {{ columnLabel(column) }}
                                        <span aria-hidden="true">
                                            {{
                                                sortKey === column
                                                    ? sortDirection === "asc"
                                                        ? "▲"
                                                        : "▼"
                                                    : "↕"
                                            }}
                                        </span>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="(row, rowIndex) in pageRows"
                                :key="`${activeTableKey}-${rowIndex}`"
                                class="border-b border-gray-100 last:border-b-0 hover:bg-gray-50 dark:border-gray-800 dark:hover:bg-gray-800/70"
                            >
                                <td
                                    v-for="column in columns"
                                    :key="column"
                                    class="max-w-64 whitespace-normal break-words px-3 py-2 align-top"
                                >
                                    {{ cellValue(row[column], column) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p
                        v-else
                        class="p-6 text-center text-sm text-gray-500 dark:text-gray-400"
                    >
                        Tidak ada data yang cocok.
                    </p>
                </div>

                <div
                    v-if="filteredRows.length > 0"
                    class="flex flex-wrap items-center justify-between gap-3 text-sm text-gray-600 dark:text-gray-300"
                >
                    <label class="flex min-h-10 items-center gap-2">
                        Baris per halaman
                        <select
                            v-model.number="pageSize"
                            class="min-h-10 rounded-lg border-gray-300 py-1 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                        >
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </label>
                    <div class="flex items-center gap-2">
                        <span>Halaman {{ currentPage }} dari {{ totalPages }}</span>
                        <button
                            type="button"
                            :disabled="currentPage <= 1"
                            class="min-h-10 rounded-lg border border-gray-300 px-3 font-semibold disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600"
                            @click="currentPage -= 1"
                        >
                            Sebelumnya
                        </button>
                        <button
                            type="button"
                            :disabled="currentPage >= totalPages"
                            class="min-h-10 rounded-lg border border-gray-300 px-3 font-semibold disabled:cursor-not-allowed disabled:opacity-50 dark:border-gray-600"
                            @click="currentPage += 1"
                        >
                            Berikutnya
                        </button>
                    </div>
                </div>
            </section>
        </main>
    </AuthenticatedLayout>
</template>
