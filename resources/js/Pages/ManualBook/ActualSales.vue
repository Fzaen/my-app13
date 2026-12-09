<script setup>
import { computed, ref, watch } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, router } from "@inertiajs/vue3";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    date: {
        type: String,
        required: true,
    },
    rows: {
        type: Array,
        required: true,
    },
});

const columns = [
    { key: "nopb", label: "NOPB" },
    { key: "tglpb", label: "Tanggal PB" },
    { key: "trjd_cus_kodemember", label: "Kode Member" },
    { key: "trjd", label: "TRJD" },
    { key: "jh", label: "JH" },
    { key: "header_amt", label: "Nominal Header", numeric: true },
    { key: "detail_amt", label: "Nominal Detail", numeric: true },
    { key: "selisih", label: "Selisih", numeric: true },
    { key: "status_perbandingan", label: "Status" },
];

const selectedDate = ref(props.date);
const tableRows = ref(props.rows);
const search = ref("");
const sortKey = ref("trjd");
const sortDirection = ref("ascending");
const copyMessage = ref("");
const exportMessage = ref("");
const exporting = ref(false);
const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 2,
});
const collator = new Intl.Collator("id-ID", {
    numeric: true,
    sensitivity: "base",
});

watch(
    () => props.date,
    (date) => {
        selectedDate.value = date;
    },
);

watch(
    () => props.rows,
    (rows) => {
        tableRows.value = rows;
    },
);

const filteredRows = computed(() => {
    const term = search.value.trim().toLocaleLowerCase("id-ID");
    const matches = tableRows.value.filter((row) =>
        term === ""
            ? true
            : columns.some((column) =>
                  String(row[column.key] ?? "")
                      .toLocaleLowerCase("id-ID")
                      .includes(term),
              ),
    );
    const direction = sortDirection.value === "ascending" ? 1 : -1;
    const column = columns.find(({ key }) => key === sortKey.value);

    return matches
        .map((row, index) => ({ row, index }))
        .sort((left, right) => {
            const leftValue = left.row[sortKey.value];
            const rightValue = right.row[sortKey.value];
            let comparison = 0;

            if (leftValue === null || leftValue === undefined) {
                comparison = rightValue === null || rightValue === undefined ? 0 : -1;
            } else if (rightValue === null || rightValue === undefined) {
                comparison = 1;
            } else if (column?.numeric) {
                comparison = Number(leftValue) - Number(rightValue);
            } else {
                comparison = collator.compare(String(leftValue), String(rightValue));
            }

            return comparison === 0
                ? left.index - right.index
                : comparison * direction;
        })
        .map(({ row }) => row);
});

const changeSort = (column) => {
    if (sortKey.value === column.key) {
        sortDirection.value =
            sortDirection.value === "ascending" ? "descending" : "ascending";

        return;
    }

    sortKey.value = column.key;
    sortDirection.value = "ascending";
};

const sortAriaValue = (column) =>
    sortKey.value === column.key ? sortDirection.value : "none";

const formatValue = (value, column) => {
    if (value === null || value === undefined || value === "") {
        return "";
    }

    return column.numeric ? numberFormatter.format(Number(value)) : value;
};

const updateDate = () => {
    router.get(
        route("manual-book.actual-sales"),
        { date: selectedDate.value },
        { preserveScroll: true, preserveState: true, replace: true },
    );
};

const copyRows = async () => {
    const values = [
        columns.map((column) => column.label),
        ...filteredRows.value.map((row) =>
            columns.map((column) => row[column.key] ?? ""),
        ),
    ];

    try {
        await copyTextToClipboard(
            values.map((value) => value.join("\t")).join("\n"),
        );
        copyMessage.value = `${filteredRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        copyMessage.value =
            error instanceof Error
                ? `Tabel tidak berhasil disalin: ${error.message}`
                : "Tabel tidak berhasil disalin.";
    }
};

const exportRows = async () => {
    if (filteredRows.value.length === 0) {
        exportMessage.value = "Tidak ada baris untuk diekspor.";

        return;
    }

    exporting.value = true;
    exportMessage.value = "";

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        if (!csrfToken) {
            throw new Error("Token keamanan halaman tidak ditemukan.");
        }

        const response = await fetch(route("manual-book.actual-sales.export"), {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
            },
            body: JSON.stringify({
                date: props.date,
                row_keys: filteredRows.value.map((row) => row.row_key),
            }),
        });

        if (!response.ok) {
            throw new Error(`Export Excel gagal (HTTP ${response.status}).`);
        }

        const fileUrl = URL.createObjectURL(await response.blob());
        const downloadLink = document.createElement("a");
        downloadLink.href = fileUrl;
        downloadLink.download = `actual-sales-${props.date}.xlsx`;
        document.body.appendChild(downloadLink);
        downloadLink.click();
        downloadLink.remove();
        window.setTimeout(() => URL.revokeObjectURL(fileUrl), 1000);
    } catch (error) {
        exportMessage.value =
            error instanceof Error ? error.message : "Export Excel gagal.";
    } finally {
        exporting.value = false;
    }
};
</script>

<template>
    <Head title="Cek Actual Sales" />

    <AuthenticatedLayout>
        <div class="w-full px-2 pb-4 pt-20 sm:px-4">
            <section
                class="w-full space-y-3 rounded-xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <form
                        class="flex flex-wrap items-center gap-2"
                        @submit.prevent="updateDate"
                    >
                        <label
                            for="actual-sales-date"
                            class="text-sm font-semibold text-gray-700 dark:text-gray-200"
                        >
                            Tanggal transaksi
                        </label>
                        <input
                            id="actual-sales-date"
                            v-model="selectedDate"
                            type="date"
                            required
                            class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700"
                        >
                            Tampilkan
                        </button>
                    </form>

                    <button
                        type="button"
                        :disabled="exporting || filteredRows.length === 0"
                        class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="exportRows"
                    >
                        {{ exporting ? "Mengekspor..." : "Export Excel" }}
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label class="sr-only" for="actual-sales-search">
                        Cari tabel Actual Sales
                    </label>
                    <input
                        id="actual-sales-search"
                        v-model="search"
                        type="search"
                        placeholder="Cari di seluruh kolom..."
                        class="min-w-0 flex-1 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                    <button
                        type="button"
                        class="shrink-0 rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="copyRows"
                    >
                        Salin seluruh tabel
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p
                        role="status"
                        class="text-xs text-gray-600 dark:text-gray-300"
                    >
                        {{ copyMessage }}
                    </p>
                    <p
                        v-if="exportMessage"
                        role="alert"
                        class="text-xs text-red-600 dark:text-red-400"
                    >
                        {{ exportMessage }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ filteredRows.length }} dari {{ tableRows.length }} baris
                        — {{ props.date }}
                    </p>
                </div>

                <div
                    class="h-[calc(100vh-15rem)] min-h-80 overflow-auto rounded-lg border border-gray-200 dark:border-gray-700"
                >
                    <table
                        class="w-full min-w-max border-separate border-spacing-0 text-left text-sm text-gray-800 dark:text-gray-100"
                    >
                        <thead class="sticky top-0 z-10">
                            <tr>
                                <th
                                    v-for="column in columns"
                                    :key="column.key"
                                    scope="col"
                                    :aria-sort="sortAriaValue(column)"
                                    class="whitespace-nowrap border-b border-gray-300 bg-cyan-100 px-3 py-2 font-semibold dark:border-gray-600 dark:bg-slate-800"
                                >
                                    <button
                                        type="button"
                                        class="flex items-center gap-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                        :aria-label="`Urutkan ${column.label}, saat ini ${sortAriaValue(column)}`"
                                        @click="changeSort(column)"
                                    >
                                        {{ column.label }}
                                        <span aria-hidden="true">
                                            {{
                                                sortKey === column.key
                                                    ? sortDirection === "ascending"
                                                        ? "↑"
                                                        : "↓"
                                                    : "↕"
                                            }}
                                        </span>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in filteredRows"
                                :key="row.row_key"
                                class="odd:bg-white even:bg-gray-50 dark:odd:bg-gray-900 dark:even:bg-gray-800"
                            >
                                <td
                                    v-for="column in columns"
                                    :key="column.key"
                                    class="whitespace-nowrap border-b border-gray-100 px-3 py-2 dark:border-gray-700"
                                >
                                    {{ formatValue(row[column.key], column) }}
                                </td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td
                                    :colspan="columns.length"
                                    class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Tidak ada data Actual Sales pada tanggal ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
