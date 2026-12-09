<script setup>
import { computed, ref } from "vue";
import { copyTextToClipboard } from "@/clipboard";
import { filterAndSortTableRows } from "@/tableUtils";

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    columns: {
        type: Array,
        required: true,
    },
    emptyMessage: {
        type: String,
        default: "Tidak ada data untuk ditampilkan.",
    },
    defaultSortColumn: {
        type: String,
        default: "",
    },
    defaultSortDirection: {
        type: String,
        default: "asc",
    },
});

const search = ref("");
const sortState = ref({
    column: props.defaultSortColumn || props.columns[0]?.key || "",
    direction: props.defaultSortDirection,
});
const copyMessage = ref("");
const copying = ref(false);

const visibleRows = computed(() =>
    filterAndSortTableRows(props.rows, search.value, sortState.value),
);

const toggleSort = (column) => {
    sortState.value.direction =
        sortState.value.column === column && sortState.value.direction === "asc"
            ? "desc"
            : "asc";
    sortState.value.column = column;
};

const sortIcon = (column) => {
    if (sortState.value.column !== column) {
        return "↕";
    }

    return sortState.value.direction === "asc" ? "↑" : "↓";
};

const sortDirection = (column) => {
    if (sortState.value.column !== column) {
        return "none";
    }

    return sortState.value.direction === "asc" ? "ascending" : "descending";
};

const formatCell = (value, format) => {
    if (value === null || value === undefined || value === "") {
        return "—";
    }

    if (format === "number" || format === "currency") {
        const formatted = Number(value).toLocaleString("id-ID");

        return format === "currency" ? `Rp ${formatted}` : formatted;
    }

    if (format === "date" || format === "datetime") {
        const date = new Date(String(value).replace(" ", "T"));

        if (Number.isNaN(date.getTime())) {
            return String(value);
        }

        const options =
            format === "datetime"
                ? { dateStyle: "medium", timeStyle: "short" }
                : { dateStyle: "medium" };

        return new Intl.DateTimeFormat("id-ID", options).format(date);
    }

    return String(value);
};

const copyTable = async () => {
    const tableRows = [
        props.columns.map((column) => column.label),
        ...visibleRows.value.map((row) =>
            props.columns.map((column) =>
                formatCell(row[column.key], column.format),
            ),
        ),
    ];

    copying.value = true;
    copyMessage.value = "";

    try {
        await copyTextToClipboard(
            tableRows.map((row) => row.join("\t")).join("\n"),
        );
        copyMessage.value = `${new Intl.NumberFormat("id-ID").format(visibleRows.value.length)} baris tabel berhasil disalin.`;
    } catch {
        copyMessage.value =
            "Tabel tidak dapat disalin. Periksa izin clipboard browser.";
    } finally {
        copying.value = false;
    }
};
</script>

<template>
    <section
        class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900"
    >
        <div
            class="flex flex-col gap-3 border-b border-gray-200 p-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between"
        >
            <h2 class="text-base font-bold text-gray-900 dark:text-gray-100">
                {{ title }}
            </h2>
            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
                <label class="sr-only" :for="`table-search-${title}`">
                    Cari pada tabel {{ title }}
                </label>
                <input
                    :id="`table-search-${title}`"
                    v-model="search"
                    type="search"
                    placeholder="Cari di tabel..."
                    class="min-h-10 min-w-0 flex-1 rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 outline-none focus:border-cyan-500 focus:ring-2 focus:ring-cyan-500/30 dark:border-gray-600 dark:bg-gray-950 dark:text-gray-100 sm:w-56"
                />
                <button
                    type="button"
                    :disabled="copying"
                    class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-lg border border-cyan-300 px-3 py-2 text-sm font-semibold text-cyan-800 transition hover:bg-cyan-50 disabled:cursor-wait disabled:opacity-60 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950"
                    @click="copyTable"
                >
                    {{ copying ? "Menyalin..." : "Salin seluruh tabel" }}
                </button>
            </div>
        </div>

        <p
            v-if="copyMessage"
            class="px-4 pt-3 text-sm text-gray-600 dark:text-gray-300"
            role="status"
        >
            {{ copyMessage }}
        </p>

        <div class="overflow-x-auto">
            <table class="w-full min-w-max text-left text-sm">
                <caption class="sr-only">
                    {{ title }}
                </caption>
                <thead
                    class="bg-cyan-50 text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                >
                    <tr>
                        <th
                            v-for="column in columns"
                            :key="column.key"
                            scope="col"
                            :aria-sort="sortDirection(column.key)"
                            class="whitespace-nowrap px-4 py-3"
                        >
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 font-bold hover:text-cyan-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:hover:text-cyan-200"
                                :aria-label="`Urutkan ${column.label}`"
                                @click="toggleSort(column.key)"
                            >
                                {{ column.label }}
                                <span aria-hidden="true">{{
                                    sortIcon(column.key)
                                }}</span>
                            </button>
                        </th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="(row, rowIndex) in visibleRows"
                        :key="row.member_code || row.transaction_code || row.month || rowIndex"
                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                    >
                        <td
                            v-for="column in columns"
                            :key="column.key"
                            class="max-w-80 whitespace-normal break-words px-4 py-3 text-gray-700 dark:text-gray-200"
                            :class="
                                column.align === 'right' ? 'text-right' : ''
                            "
                        >
                            <slot
                                :name="`cell-${column.key}`"
                                :row="row"
                                :column="column"
                            >
                                {{ formatCell(row[column.key], column.format) }}
                            </slot>
                        </td>
                    </tr>
                    <tr v-if="visibleRows.length === 0">
                        <td
                            :colspan="columns.length"
                            class="px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400"
                        >
                            {{ emptyMessage }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
</template>
