<script setup>
import { computed, ref } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head } from "@inertiajs/vue3";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    rows: {
        type: Array,
        required: true,
    },
});

const columns = [
    { key: "namadept", label: "Departemen" },
    { key: "plu", label: "PLU" },
    { key: "desk", label: "Deskripsi" },
    { key: "frac", label: "Frac", numeric: true },
    { key: "tagigr", label: "Tag IGR" },
    { key: "stockctn", label: "Stok CTN", numeric: true },
    { key: "poout", label: "POOUT", numeric: true },
    { key: "avgqty_6m", label: "6M", group: "avgqty", numeric: true },
    { key: "avgqty_3m", label: "3M", group: "avgqty", numeric: true },
    { key: "avgqty_1m", label: "1M", group: "avgqty", numeric: true },
    { key: "avgqty_max", label: "Bulan Terbanyak", group: "avgqty", numeric: true },
    { key: "avgmm_6m", label: "6M", group: "avgmm", numeric: true },
    { key: "avgmm_3m", label: "3M", group: "avgmm", numeric: true },
    { key: "avgmm_1m", label: "1M", group: "avgmm", numeric: true },
    { key: "avgmm_max", label: "Bulan Terbanyak", group: "avgmm", numeric: true },
    { key: "dsi_6m", label: "6M", group: "dsi", numeric: true },
    { key: "dsi_3m", label: "3M", group: "dsi", numeric: true },
    { key: "dsi_1m", label: "1M", group: "dsi", numeric: true },
    { key: "dsistock", label: "Stok", group: "dsi", numeric: true },
    { key: "dsi_hari", label: "Hari", group: "dsi", numeric: true },
    { key: "saran_order", label: "Saran Order", numeric: true, editable: true },
];

const columnGroups = [
    { key: "avgqty", label: "Avg Qty" },
    { key: "avgmm", label: "Avg Member" },
    { key: "dsi", label: "DSI" },
];
const tableRows = ref(props.rows.map((row) => ({ ...row })));
const visibleColumnKeys = ref(columns.map((column) => column.key));
const search = ref("");
const sortKey = ref("plu");
const sortDirection = ref("ascending");
const tableFontSize = ref(11);
const columnMenuOpen = ref(false);
const copyMessage = ref("");
const exportMessage = ref("");
const columnMessage = ref("");
const exporting = ref(false);
const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 2,
});
const collator = new Intl.Collator("id-ID", {
    numeric: true,
    sensitivity: "base",
});

const visibleColumns = computed(() =>
    columns.filter((column) => visibleColumnKeys.value.includes(column.key)),
);
const headerBlocks = computed(() => {
    const blocks = [];

    for (const column of visibleColumns.value) {
        const previousBlock = blocks.at(-1);

        if (column.group === undefined) {
            blocks.push({ type: "single", column });
        } else if (
            previousBlock?.type === "group" &&
            previousBlock.group === column.group
        ) {
            previousBlock.columns.push(column);
        } else {
            blocks.push({
                type: "group",
                group: column.group,
                label: columnGroups.find(({ key }) => key === column.group).label,
                columns: [column],
            });
        }
    }

    return blocks;
});

const filteredRows = computed(() => {
    const searchTerm = search.value.trim().toLocaleLowerCase("id-ID");
    const matchingRows = tableRows.value.filter((row) =>
        searchTerm === ""
            ? true
            : visibleColumns.value.some((column) =>
                  String(row[column.key] ?? "")
                      .toLocaleLowerCase("id-ID")
                      .includes(searchTerm),
              ),
    );
    const direction = sortDirection.value === "ascending" ? 1 : -1;

    return matchingRows
        .map((row, index) => ({ row, index }))
        .sort((left, right) => {
            const column = columns.find(({ key }) => key === sortKey.value);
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

const canExport = computed(
    () =>
        !exporting.value &&
        filteredRows.value.length > 0 &&
        (!visibleColumnKeys.value.includes("saran_order") ||
            filteredRows.value.every((row) => {
            const value = String(row.saran_order ?? "").trim();
            const quantity = Number(value);

            return (
                value !== "" &&
                Number.isInteger(quantity) &&
                quantity >= 0 &&
                quantity <= 999999999
            );
            })),
);

const applyVisibleColumns = (nextKeys) => {
    if (nextKeys.length === 0) {
        columnMessage.value = "Minimal satu kolom harus tetap ditampilkan.";

        return;
    }

    visibleColumnKeys.value = columns
        .filter((column) => nextKeys.includes(column.key))
        .map((column) => column.key);
    columnMessage.value = "";

    if (!visibleColumnKeys.value.includes(sortKey.value)) {
        sortKey.value = visibleColumnKeys.value[0];
    }
};

const toggleColumn = (columnKey) => {
    const nextKeys = visibleColumnKeys.value.includes(columnKey)
        ? visibleColumnKeys.value.filter((key) => key !== columnKey)
        : [...visibleColumnKeys.value, columnKey];

    applyVisibleColumns(nextKeys);
};

const toggleColumnGroup = (groupKey) => {
    const groupKeys = columns
        .filter((column) => column.group === groupKey)
        .map((column) => column.key);
    const groupIsFullyVisible = groupKeys.every((key) =>
        visibleColumnKeys.value.includes(key),
    );
    const nextKeys = groupIsFullyVisible
        ? visibleColumnKeys.value.filter((key) => !groupKeys.includes(key))
        : [...visibleColumnKeys.value, ...groupKeys];

    applyVisibleColumns(nextKeys);
};

const isGroupVisible = (groupKey) =>
    columns
        .filter((column) => column.group === groupKey)
        .every((column) => visibleColumnKeys.value.includes(column.key));
const groupColumns = (groupKey) =>
    columns.filter((column) => column.group === groupKey);
const individualColumns = columns.filter((column) => column.group === undefined);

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

const copyRows = async () => {
    const topHeadings = [];
    const subHeadings = [];

    for (const block of headerBlocks.value) {
        if (block.type === "single") {
            topHeadings.push(block.column.label);
            subHeadings.push("");
        } else {
            block.columns.forEach((column, index) => {
                topHeadings.push(index === 0 ? block.label : "");
                subHeadings.push(column.label);
            });
        }
    }
    const values = [
        topHeadings,
        subHeadings,
        ...filteredRows.value.map((row) =>
            visibleColumns.value.map((column) => row[column.key] ?? ""),
        ),
    ];
    const text = values.map((value) => value.join("\t")).join("\n");

    try {
        await copyTextToClipboard(text);
        copyMessage.value = `${filteredRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        copyMessage.value =
            error instanceof Error
                ? `Tabel tidak berhasil disalin: ${error.message}`
                : "Tabel tidak berhasil disalin.";
    }
};

const exportRows = async () => {
    if (!canExport.value) {
        exportMessage.value =
            "Pastikan saran order pada semua baris yang tampil berisi bilangan bulat >= 0.";

        return;
    }

    exporting.value = true;
    exportMessage.value = "";

    try {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        if (!csrfToken) {
            throw new Error("Token keamanan halaman tidak ditemukan.");
        }

        const response = await fetch(route("monitoring.pb.export"), {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
            },
            body: JSON.stringify({
                plu_order: filteredRows.value.map((row) => String(row.plu)),
                columns: visibleColumns.value.map((column) => column.key),
                saran_order: Object.fromEntries(
                    filteredRows.value.map((row) => [
                        String(row.plu),
                        Number(row.saran_order),
                    ]),
                ),
            }),
        });

        if (!response.ok) {
            throw new Error(`Export Excel gagal (HTTP ${response.status}).`);
        }

        const fileUrl = URL.createObjectURL(await response.blob());
        const downloadLink = document.createElement("a");
        downloadLink.href = fileUrl;
        downloadLink.download = "monitoring-pb.xlsx";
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
    <Head title="Monitoring PB" />

    <AuthenticatedLayout>
        <div class="w-full px-2 pb-4 pt-20 sm:px-4">
            <section
                class="w-full space-y-3 rounded-xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900"
            >
                <div
                    class="flex flex-wrap items-center justify-between gap-3"
                >
                    <div class="flex min-w-0 flex-1 items-center gap-2">
                        <label class="sr-only" for="monitoring-pb-search">
                            Cari tabel monitoring PB
                        </label>
                        <input
                            id="monitoring-pb-search"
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
                        <div class="relative shrink-0">
                            <button
                                type="button"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                                :aria-expanded="columnMenuOpen"
                                aria-controls="monitoring-pb-column-menu"
                                @click="columnMenuOpen = !columnMenuOpen"
                            >
                                Kolom ({{ visibleColumns.length }}/{{ columns.length }})
                            </button>
                            <div
                                v-if="columnMenuOpen"
                                id="monitoring-pb-column-menu"
                                class="absolute left-0 z-30 mt-2 max-h-[70vh] w-72 overflow-y-auto rounded-xl border border-gray-200 bg-white p-3 shadow-xl dark:border-gray-700 dark:bg-gray-900"
                            >
                                <div
                                    v-for="group in columnGroups"
                                    :key="group.key"
                                    class="border-b border-gray-100 py-2 last:border-b-0 dark:border-gray-700"
                                >
                                    <div class="mb-1 flex items-center justify-between gap-2">
                                        <h2 class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                            {{ group.label }}
                                        </h2>
                                        <button
                                            type="button"
                                            class="text-xs font-medium text-indigo-600 hover:underline dark:text-indigo-300"
                                            :aria-pressed="isGroupVisible(group.key)"
                                            @click="toggleColumnGroup(group.key)"
                                        >
                                            {{ isGroupVisible(group.key) ? "Sembunyikan grup" : "Tampilkan grup" }}
                                        </button>
                                    </div>
                                    <label
                                        v-for="column in groupColumns(group.key)"
                                        :key="column.key"
                                        class="flex items-center gap-2 rounded px-1 py-1 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="visibleColumnKeys.includes(column.key)"
                                            @change="toggleColumn(column.key)"
                                        />
                                        {{ group.label }} {{ column.label }}
                                    </label>
                                </div>
                                <div class="pt-2">
                                    <h2 class="mb-1 text-sm font-semibold text-gray-800 dark:text-gray-100">
                                        Kolom lainnya
                                    </h2>
                                    <label
                                        v-for="column in individualColumns"
                                        :key="column.key"
                                        class="flex items-center gap-2 rounded px-1 py-1 text-sm text-gray-700 hover:bg-gray-50 dark:text-gray-200 dark:hover:bg-gray-800"
                                    >
                                        <input
                                            type="checkbox"
                                            :checked="visibleColumnKeys.includes(column.key)"
                                            @change="toggleColumn(column.key)"
                                        />
                                        {{ column.label }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
                            Ukuran tulisan
                        </span>
                        <button
                            type="button"
                            aria-label="Kecilkan tulisan tabel"
                            :disabled="tableFontSize <= 9"
                            class="rounded-md border border-gray-300 px-2 py-1 text-sm font-semibold text-gray-700 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-200"
                            @click="tableFontSize = Math.max(9, tableFontSize - 1)"
                        >
                            A-
                        </button>
                        <button
                            type="button"
                            aria-label="Besarkan tulisan tabel"
                            :disabled="tableFontSize >= 16"
                            class="rounded-md border border-gray-300 px-2 py-1 text-sm font-semibold text-gray-700 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-200"
                            @click="tableFontSize = Math.min(16, tableFontSize + 1)"
                        >
                            A+
                        </button>
                        <button
                            type="button"
                            :disabled="!canExport"
                            class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                            @click="exportRows"
                        >
                            {{ exporting ? "Mengekspor..." : "Export Excel" }}
                        </button>
                    </div>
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
                    <p
                        v-if="columnMessage"
                        role="status"
                        class="text-xs text-amber-700 dark:text-amber-300"
                    >
                        {{ columnMessage }}
                    </p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Menampilkan {{ filteredRows.length }} dari
                        {{ tableRows.length }} baris.
                    </p>
                </div>

                <div
                    class="h-[calc(100vh-13rem)] min-h-80 overflow-auto rounded-lg border border-gray-200 dark:border-gray-700"
                >
                    <table
                        class="w-full min-w-max border-separate border-spacing-0 text-left text-gray-800 dark:text-gray-100"
                        :style="{ fontSize: `${tableFontSize}px` }"
                    >
                        <thead class="sticky top-0 z-20">
                            <tr>
                                <template
                                    v-for="block in headerBlocks"
                                    :key="block.type === 'single' ? block.column.key : block.group"
                                >
                                    <th
                                        v-if="block.type === 'single'"
                                        :aria-sort="sortAriaValue(block.column)"
                                        rowspan="2"
                                        scope="col"
                                        class="whitespace-nowrap border-b border-gray-300 bg-cyan-100 px-2 py-2 font-semibold dark:border-gray-600 dark:bg-slate-800"
                                    >
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                            :aria-label="`Urutkan ${block.column.label}, saat ini ${sortAriaValue(block.column)}`"
                                            @click="changeSort(block.column)"
                                        >
                                            {{ block.column.label }}
                                            <span aria-hidden="true">
                                                {{
                                                    sortKey === block.column.key
                                                        ? sortDirection === "ascending"
                                                            ? "↑"
                                                            : "↓"
                                                        : "↕"
                                                }}
                                            </span>
                                        </button>
                                    </th>
                                    <th
                                        v-else
                                        :colspan="block.columns.length"
                                        scope="colgroup"
                                        class="whitespace-nowrap border-b border-gray-300 bg-cyan-100 px-2 py-1 text-center font-semibold dark:border-gray-600 dark:bg-slate-800"
                                    >
                                        {{ block.label }}
                                    </th>
                                </template>
                            </tr>
                            <tr>
                                <th
                                    v-for="column in visibleColumns.filter((item) => item.group !== undefined)"
                                    :key="column.key"
                                    scope="col"
                                    :aria-sort="sortAriaValue(column)"
                                    class="whitespace-nowrap border-b border-gray-300 bg-cyan-100 px-2 py-1 font-semibold dark:border-gray-600 dark:bg-slate-800"
                                >
                                    <button
                                        type="button"
                                        class="flex w-full items-center gap-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                        :aria-label="`Urutkan ${column.group} ${column.label}, saat ini ${sortAriaValue(column)}`"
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
                                :key="row.plu"
                                class="border-b border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-700 dark:odd:bg-gray-900 dark:even:bg-gray-800"
                            >
                                <td
                                    v-for="column in visibleColumns"
                                    :key="column.key"
                                    class="whitespace-nowrap border-b border-gray-100 px-2 py-1.5 dark:border-gray-700"
                                    :class="
                                        column.editable
                                            ? 'bg-amber-50 dark:bg-amber-950/40'
                                            : ''
                                    "
                                >
                                    <input
                                        v-if="column.editable"
                                        v-model.number="row[column.key]"
                                        type="number"
                                        min="0"
                                        max="999999999"
                                        step="1"
                                        required
                                        :aria-label="`Saran order PLU ${row.plu}`"
                                        class="w-24 rounded border-gray-300 bg-white px-1.5 py-1 text-right text-inherit shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-800"
                                    />
                                    <span v-else>
                                        {{ formatValue(row[column.key], column) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td
                                    :colspan="visibleColumns.length"
                                    class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Tidak ada data yang cocok dengan pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
