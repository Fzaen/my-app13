<script setup>
import { computed, ref, watch } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import { Head, router } from "@inertiajs/vue3";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    date: {
        type: String,
        required: true,
    },
    tab: {
        type: String,
        default: "actual-sales",
    },
    actualSalesRows: {
        type: Array,
        required: true,
    },
    cashbackRows: {
        type: Array,
        required: true,
    },
});

const actualSalesColumns = [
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

const cashbackColumns = [
    { key: "kode_member", label: "Kode Member" },
    { key: "tglpb", label: "Tanggal PB" },
    { key: "nopb", label: "NOPB" },
    { key: "pbstruk", label: "PB Struk" },
    { key: "tgl_trans", label: "Tanggal Transaksi" },
    { key: "total_cborder_klikigr", label: "CB Order KlikIgr", numeric: true },
    { key: "total_cbreal_klikigr", label: "CB Real KlikIgr", numeric: true },
    { key: "total_cbmpromosi", label: "CB M Promosi", numeric: true },
    { key: "total_cb_promosi", label: "CB Promosi", numeric: true },
    { key: "total_qtymcb", label: "Qty MCB", numeric: true },
    { key: "status_perbandingan_total", label: "Status Perbandingan" },
];

const detailColumns = [
    { key: "kode_member", label: "Kode Member" },
    { key: "tglpb", label: "Tanggal PB" },
    { key: "nopb", label: "NOPB" },
    { key: "pbstruk", label: "PB Struk" },
    { key: "tgl_trans", label: "Tanggal Transaksi" },
    { key: "kode_promo", label: "Kode Promo" },
    { key: "cborder_klikigr", label: "CB Order KlikIgr", numeric: true },
    { key: "cbreal_klikigr", label: "CB Real KlikIgr", numeric: true },
    { key: "cbmpromosi", label: "CB M Promosi", numeric: true },
    { key: "cb_promosi", label: "CB Promosi", numeric: true },
    { key: "qtymcb", label: "Qty MCB", numeric: true },
    { key: "status_perbandingan", label: "Status Perbandingan" },
];

const actualDetailColumns = [
    { key: "nopb", label: "NOPB" },
    { key: "tglpb", label: "Tanggal PB" },
    { key: "mm", label: "Kode Member" },
    { key: "nama", label: "Nama Member" },
    { key: "obi_prdcd", label: "PLU" },
    { key: "rphobi", label: "RPH OBI", numeric: true },
    { key: "rphd", label: "RPH TRJD", numeric: true },
    { key: "selrph", label: "Selisih RPH", numeric: true },
    { key: "obireal", label: "Qty OBI", numeric: true },
    { key: "dqty", label: "Qty TRJD", numeric: true },
    { key: "selqty", label: "Selisih Qty", numeric: true },
];

const actualHeaderDetailColumns = [
    { key: "nopb", label: "NOPB" },
    { key: "tglpb", label: "Tanggal PB" },
    { key: "obi_notrans", label: "No. Transaksi" },
    { key: "realobi", label: "Real OBI", numeric: true },
    { key: "rphstruk", label: "RPH Struk", numeric: true },
    { key: "selrph", label: "Selisih RPH", numeric: true },
    { key: "dicsobi", label: "Diskon OBI", numeric: true },
    { key: "discstruk", label: "Diskon Struk", numeric: true },
    { key: "seldisc", label: "Selisih Diskon", numeric: true },
    { key: "obi_ekspedisi", label: "Ekspedisi" },
];

const selectedDate = ref(props.date);
const activeTab = ref(props.tab);
const search = ref("");
const sortKey = ref(props.tab === "cashback" ? "pbstruk" : "trjd");
const sortDirection = ref("ascending");
const copyMessage = ref("");
const exportMessage = ref("");
const exporting = ref(false);
const detailOpen = ref(false);
const detailLoading = ref(false);
const detailError = ref("");
const detailPbstruk = ref("");
const detailRows = ref([]);
const detailSearch = ref("");
const detailSortKey = ref("kode_promo");
const detailSortDirection = ref("ascending");
const detailCopyMessage = ref("");
const actualDetailOpen = ref(false);
const actualDetailLoading = ref(false);
const actualDetailError = ref("");
const actualDetailType = ref("trjd");
const actualDetailObstruk = ref("");
const actualDetailRows = ref([]);
const actualDetailSearch = ref("");
const actualDetailSortKey = ref("obi_prdcd");
const actualDetailSortDirection = ref("ascending");
const actualDetailCopyMessage = ref("");
const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 2,
});
const collator = new Intl.Collator("id-ID", {
    numeric: true,
    sensitivity: "base",
});

const activeColumns = computed(() =>
    activeTab.value === "cashback" ? cashbackColumns : actualSalesColumns,
);
const tableRows = computed(() =>
    activeTab.value === "cashback" ? props.cashbackRows : props.actualSalesRows,
);
const actualDetailColumnsActive = computed(() =>
    actualDetailType.value === "trjd"
        ? actualDetailColumns
        : actualHeaderDetailColumns,
);

watch(
    () => props.date,
    (date) => {
        selectedDate.value = date;
    },
);

watch(
    () => props.tab,
    (tab) => {
        activeTab.value = tab;
        sortKey.value = tab === "cashback" ? "pbstruk" : "trjd";
        sortDirection.value = "ascending";
        search.value = "";
        copyMessage.value = "";
        exportMessage.value = "";
    },
);

const filterAndSortRows = (rows, columns, term, columnKey, direction) => {
    const normalizedTerm = term.trim().toLocaleLowerCase("id-ID");
    const matches = rows.filter((row) =>
        normalizedTerm === ""
            ? true
            : columns.some((column) =>
                  String(row[column.key] ?? "")
                      .toLocaleLowerCase("id-ID")
                      .includes(normalizedTerm),
              ),
    );
    const sortDirectionValue = direction === "ascending" ? 1 : -1;
    const column = columns.find(({ key }) => key === columnKey);

    return matches
        .map((row, index) => ({ row, index }))
        .sort((left, right) => {
            const leftValue = left.row[columnKey];
            const rightValue = right.row[columnKey];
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
                : comparison * sortDirectionValue;
        })
        .map(({ row }) => row);
};

const filteredRows = computed(() =>
    filterAndSortRows(
        tableRows.value,
        activeColumns.value,
        search.value,
        sortKey.value,
        sortDirection.value,
    ),
);

const filteredDetailRows = computed(() =>
    filterAndSortRows(
        detailRows.value,
        detailColumns,
        detailSearch.value,
        detailSortKey.value,
        detailSortDirection.value,
    ),
);

const filteredActualDetailRows = computed(() =>
    filterAndSortRows(
        actualDetailRows.value,
        actualDetailColumnsActive.value,
        actualDetailSearch.value,
        actualDetailSortKey.value,
        actualDetailSortDirection.value,
    ),
);

const changeSort = (column, detail = false) => {
    const currentKey = detail ? detailSortKey : sortKey;
    const currentDirection = detail ? detailSortDirection : sortDirection;

    if (currentKey.value === column.key) {
        currentDirection.value =
            currentDirection.value === "ascending" ? "descending" : "ascending";

        return;
    }

    currentKey.value = column.key;
    currentDirection.value = "ascending";
};

const sortAriaValue = (column, detail = false) => {
    const currentKey = detail ? detailSortKey.value : sortKey.value;
    const currentDirection = detail
        ? detailSortDirection.value
        : sortDirection.value;

    return currentKey === column.key ? currentDirection : "none";
};

const changeActualDetailSort = (column) => {
    if (actualDetailSortKey.value === column.key) {
        actualDetailSortDirection.value =
            actualDetailSortDirection.value === "ascending"
                ? "descending"
                : "ascending";

        return;
    }

    actualDetailSortKey.value = column.key;
    actualDetailSortDirection.value = "ascending";
};

const actualDetailSortAria = (column) =>
    actualDetailSortKey.value === column.key
        ? actualDetailSortDirection.value
        : "none";

const formatValue = (value, column) => {
    if (value === null || value === undefined || value === "") {
        return "";
    }

    return column.numeric ? numberFormatter.format(Number(value)) : value;
};

const hasActualDetailDifference = (value) =>
    value !== null &&
    value !== undefined &&
    value !== "" &&
    Number.isFinite(Number(value)) &&
    Number(value) !== 0;

const isActualDetailDifference = (row, column) => {
    const differenceColumns =
        actualDetailType.value === "trjd"
            ? ["selrph", "selqty"]
            : ["selrph", "seldisc"];

    return (
        differenceColumns.includes(column.key) &&
        hasActualDetailDifference(row[column.key])
    );
};

const updateDate = () => {
    router.get(
        route("manual-book.actual-sales"),
        { date: selectedDate.value, tab: activeTab.value },
        { preserveScroll: true, preserveState: true, replace: true },
    );
};

const selectTab = (tab) => {
    if (activeTab.value === tab) {
        return;
    }

    activeTab.value = tab;
    sortKey.value = tab === "cashback" ? "pbstruk" : "trjd";
    sortDirection.value = "ascending";
    search.value = "";
    copyMessage.value = "";
    exportMessage.value = "";
};

const copyTable = async (rows, columns, messageRef) => {
    const values = [
        columns.map((column) => column.label),
        ...rows.map((row) => columns.map((column) => row[column.key] ?? "")),
    ];

    try {
        await copyTextToClipboard(values.map((value) => value.join("\t")).join("\n"));
        messageRef.value = `${rows.length} baris berhasil disalin.`;
    } catch (error) {
        messageRef.value =
            error instanceof Error
                ? `Tabel tidak berhasil disalin: ${error.message}`
                : "Tabel tidak berhasil disalin.";
    }
};

const copyRows = () =>
    copyTable(filteredRows.value, activeColumns.value, copyMessage);
const copyDetailRows = () =>
    copyTable(filteredDetailRows.value, detailColumns, detailCopyMessage);
const copyActualDetailRows = () =>
    copyTable(
        filteredActualDetailRows.value,
        actualDetailColumnsActive.value,
        actualDetailCopyMessage,
    );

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

        const routeName =
            activeTab.value === "cashback"
                ? "manual-book.actual-sales.cashback.export"
                : "manual-book.actual-sales.export";
        const response = await fetch(route(routeName), {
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
        downloadLink.download =
            activeTab.value === "cashback"
                ? `actual-sales-cashback-${props.date}.xlsx`
                : `actual-sales-${props.date}.xlsx`;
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

const openActualDetails = async (obstruk, type) => {
    actualDetailOpen.value = true;
    actualDetailLoading.value = true;
    actualDetailError.value = "";
    actualDetailType.value = type;
    actualDetailObstruk.value = obstruk;
    actualDetailRows.value = [];
    actualDetailSearch.value = "";
    actualDetailSortKey.value = type === "trjd" ? "obi_prdcd" : "tglpb";
    actualDetailSortDirection.value = "ascending";
    actualDetailCopyMessage.value = "";

    try {
        const routeName =
            type === "trjd"
                ? "manual-book.actual-sales.details"
                : "manual-book.actual-sales.header-details";
        const response = await fetch(route(routeName, { obstruk }), {
            credentials: "same-origin",
            headers: { Accept: "application/json" },
        });

        if (!response.ok) {
            throw new Error(`Detail ${type.toUpperCase()} gagal dimuat (HTTP ${response.status}).`);
        }

        actualDetailRows.value = await response.json();
    } catch (error) {
        actualDetailError.value =
            error instanceof Error
                ? error.message
                : `Detail ${type.toUpperCase()} gagal dimuat.`;
    } finally {
        actualDetailLoading.value = false;
    }
};

const openCashbackDetails = async (row) => {
    detailOpen.value = true;
    detailLoading.value = true;
    detailError.value = "";
    detailPbstruk.value = row.pbstruk;
    detailRows.value = [];
    detailSearch.value = "";
    detailCopyMessage.value = "";

    try {
        const response = await fetch(
            route("manual-book.actual-sales.cashback.details", {
                date: props.date,
                pbstruk: row.pbstruk,
            }),
            {
                credentials: "same-origin",
                headers: { Accept: "application/json" },
            },
        );

        if (!response.ok) {
            throw new Error(`Detail Cashback gagal dimuat (HTTP ${response.status}).`);
        }

        detailRows.value = await response.json();
    } catch (error) {
        detailError.value =
            error instanceof Error ? error.message : "Detail Cashback gagal dimuat.";
    } finally {
        detailLoading.value = false;
    }
};

const closeDetails = () => {
    detailOpen.value = false;
};
</script>

<template>
    <Head title="Cek Actual Sales" />

    <AuthenticatedLayout>
        <div class="w-full px-4 pb-8 pt-4 sm:px-6 lg:px-8">
            <section
                class="w-full space-y-4 rounded-2xl border border-cyan-400 bg-white p-4 shadow-[0_0_16px_rgba(34,211,238,0.2)] dark:border-cyan-800 dark:bg-gray-900 dark:shadow-[0_0_20px_rgba(34,211,238,0.2)] sm:p-6"
            >
                <div class="flex flex-wrap items-center gap-2 xl:flex-nowrap">
                    <div
                        class="logistics-tab-list flex w-fit shrink-0 gap-1.5 rounded-xl bg-gray-50 p-1.5 dark:bg-gray-950"
                        role="tablist"
                        aria-label="Jenis pengecekan"
                    >
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === 'actual-sales'"
                            class="logistics-tab inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:text-cyan-800 dark:text-gray-300 dark:hover:text-cyan-200"
                            :class="
                                activeTab === 'actual-sales'
                                    ? 'text-cyan-800 dark:text-cyan-200'
                                    : ''
                            "
                            @click="selectTab('actual-sales')"
                        >
                            Actual Sales
                            <span class="logistics-tab-count rounded-full px-1.5 py-0.5 text-[10px] font-bold">
                                {{ actualSalesRows.length }}
                            </span>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="activeTab === 'cashback'"
                            class="logistics-tab inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-xs font-semibold text-gray-600 hover:text-cyan-800 dark:text-gray-300 dark:hover:text-cyan-200"
                            :class="
                                activeTab === 'cashback'
                                    ? 'text-cyan-800 dark:text-cyan-200'
                                    : ''
                            "
                            @click="selectTab('cashback')"
                        >
                            Cashback
                            <span class="logistics-tab-count rounded-full px-1.5 py-0.5 text-[10px] font-bold">
                                {{ cashbackRows.length }}
                            </span>
                        </button>
                    </div>

                    <form
                        class="flex shrink-0 items-center gap-2"
                        @submit.prevent="updateDate"
                    >
                        <label
                            for="actual-sales-date"
                            class="shrink-0 whitespace-nowrap text-xs font-semibold text-gray-700 dark:text-gray-200"
                        >
                            Tanggal transaksi
                        </label>
                        <input
                            id="actual-sales-date"
                            v-model="selectedDate"
                            type="date"
                            required
                            class="h-9 w-32 rounded-lg border border-cyan-300 bg-white px-2 text-xs text-gray-900 shadow-[0_0_10px_rgba(34,211,238,0.15)] outline-none transition focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/40 dark:border-cyan-900 dark:bg-gray-950 dark:text-white"
                        />
                        <button
                            type="submit"
                            class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-cyan-300 bg-cyan-700 px-2.5 text-xs font-bold text-white shadow-[0_0_10px_rgba(34,211,238,0.2)] transition hover:bg-cyan-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400 dark:border-cyan-700"
                        >
                            Tampilkan
                        </button>
                    </form>

                    <label class="min-w-32 max-w-44 flex-1">
                        <span class="sr-only">
                            Cari tabel {{ activeTab === "cashback" ? "Cashback" : "Actual Sales" }}
                        </span>
                        <input
                            id="actual-sales-search"
                            v-model="search"
                            type="search"
                            placeholder="Cari di seluruh kolom..."
                            class="h-9 w-full min-w-0 rounded-lg border border-cyan-300 bg-white px-2.5 text-xs text-gray-900 shadow-[0_0_10px_rgba(34,211,238,0.15)] outline-none transition placeholder:text-gray-400 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/40 dark:border-cyan-900 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500"
                        />
                    </label>
                    <button
                        type="button"
                        class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-cyan-300 bg-white px-2.5 text-xs font-semibold text-cyan-900 shadow-[0_0_10px_rgba(34,211,238,0.15)] transition hover:bg-cyan-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400 dark:border-cyan-800 dark:bg-gray-950 dark:text-cyan-200 dark:hover:bg-cyan-950"
                        @click="copyRows"
                    >
                        Salin seluruh tabel
                    </button>
                    <button
                        type="button"
                        :disabled="exporting || filteredRows.length === 0"
                        class="inline-flex h-9 shrink-0 items-center justify-center whitespace-nowrap rounded-lg border border-cyan-300 bg-cyan-700 px-2.5 text-xs font-bold text-white shadow-[0_0_10px_rgba(34,211,238,0.2)] transition hover:bg-cyan-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-400 disabled:cursor-not-allowed disabled:opacity-50 dark:border-cyan-700"
                        @click="exportRows"
                    >
                        {{ exporting ? "Mengekspor..." : "Export Excel" }}
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p role="status" class="text-xs text-gray-600 dark:text-gray-300">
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
                    class="h-[calc(100vh-18rem)] min-h-80 overflow-auto rounded-lg border border-cyan-300 shadow-[0_0_10px_rgba(34,211,238,0.15)] dark:border-cyan-900 dark:shadow-[0_0_12px_rgba(34,211,238,0.18)]"
                >
                    <table
                        class="w-full min-w-max border-separate border-spacing-0 text-left text-sm text-gray-800 dark:text-gray-100"
                    >
                        <thead class="sticky top-0 z-10">
                            <tr>
                                <th
                                    v-for="column in activeColumns"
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
                                    v-for="column in activeColumns"
                                    :key="column.key"
                                    class="whitespace-nowrap border-b border-gray-100 px-3 py-2 dark:border-gray-700"
                                >
                                    <button
                                        v-if="activeTab === 'cashback' && column.key === 'pbstruk'"
                                        type="button"
                                        class="font-medium text-indigo-700 underline decoration-dotted underline-offset-2 hover:text-indigo-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-300 dark:hover:text-indigo-100"
                                        @click="openCashbackDetails(row)"
                                    >
                                        {{ row.pbstruk }}
                                    </button>
                                    <button
                                        v-else-if="
                                            activeTab === 'actual-sales' &&
                                            column.key === 'trjd' &&
                                            row.trjd
                                        "
                                        type="button"
                                        class="actual-sales-key-trjd rounded-sm font-semibold underline decoration-dotted underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-green-500"
                                        :aria-label="`Lihat detail TRJD ${row.trjd}`"
                                        @click="openActualDetails(row.trjd, 'trjd')"
                                    >
                                        {{ row.trjd }}
                                    </button>
                                    <button
                                        v-else-if="
                                            activeTab === 'actual-sales' &&
                                            column.key === 'jh' &&
                                            row.jh
                                        "
                                        type="button"
                                        class="actual-sales-key-jh rounded-sm font-semibold underline decoration-dotted underline-offset-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-sky-500"
                                        :aria-label="`Lihat detail JH ${row.jh}`"
                                        @click="openActualDetails(row.jh, 'jh')"
                                    >
                                        {{ row.jh }}
                                    </button>
                                    <template v-else>
                                        {{ formatValue(row[column.key], column) }}
                                    </template>
                                </td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td
                                    :colspan="activeColumns.length"
                                    class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Tidak ada data
                                    {{ activeTab === "cashback" ? "Cashback" : "Actual Sales" }}
                                    pada tanggal ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <Modal :show="detailOpen" max-width="screen" @close="closeDetails">
            <section class="max-h-[90vh] overflow-hidden rounded-xl bg-white dark:bg-gray-900">
                <header
                    class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Detail Cashback
                        </h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            PB Struk: {{ detailPbstruk }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="closeDetails"
                    >
                        Tutup
                    </button>
                </header>

                <p
                    v-if="detailLoading"
                    class="p-8 text-center text-sm text-gray-500 dark:text-gray-400"
                    role="status"
                >
                    Memuat detail Cashback...
                </p>
                <p
                    v-else-if="detailError"
                    class="m-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
                    role="alert"
                >
                    {{ detailError }}
                </p>
                <div v-else class="space-y-3 p-4">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <label class="sr-only" for="cashback-detail-search">
                            Cari pada detail Cashback
                        </label>
                        <input
                            id="cashback-detail-search"
                            v-model="detailSearch"
                            type="search"
                            placeholder="Cari di seluruh kolom..."
                            class="min-h-10 w-full rounded-lg border border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                        <button
                            type="button"
                            class="min-h-10 shrink-0 rounded-lg border border-gray-300 px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                            @click="copyDetailRows"
                        >
                            Salin seluruh tabel
                        </button>
                    </div>
                    <p
                        v-if="detailCopyMessage"
                        class="text-sm text-gray-600 dark:text-gray-300"
                        role="status"
                    >
                        {{ detailCopyMessage }}
                    </p>
                    <div
                        class="max-h-[65vh] overflow-auto rounded-lg border border-gray-200 dark:border-gray-700"
                    >
                        <table
                            class="w-full min-w-max border-separate border-spacing-0 text-left text-xs text-gray-800 dark:text-gray-100"
                        >
                            <thead class="sticky top-0 z-10">
                                <tr>
                                    <th
                                        v-for="column in detailColumns"
                                        :key="column.key"
                                        scope="col"
                                        :aria-sort="sortAriaValue(column, true)"
                                        class="whitespace-nowrap border-b border-gray-300 bg-cyan-100 px-3 py-2 font-semibold dark:border-gray-600 dark:bg-slate-800"
                                    >
                                        <button
                                            type="button"
                                            class="flex items-center gap-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                            :aria-label="`Urutkan ${column.label}, saat ini ${sortAriaValue(column, true)}`"
                                            @click="changeSort(column, true)"
                                        >
                                            {{ column.label }}
                                            <span aria-hidden="true">
                                                {{
                                                    detailSortKey === column.key
                                                        ? detailSortDirection === "ascending"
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
                                    v-for="(row, index) in filteredDetailRows"
                                    :key="`${row.kode_promo}-${index}`"
                                    class="odd:bg-white even:bg-gray-50 dark:odd:bg-gray-900 dark:even:bg-gray-800"
                                >
                                    <td
                                        v-for="column in detailColumns"
                                        :key="column.key"
                                        class="whitespace-nowrap border-b border-gray-100 px-3 py-2 dark:border-gray-700"
                                    >
                                        {{ formatValue(row[column.key], column) }}
                                    </td>
                                </tr>
                                <tr v-if="filteredDetailRows.length === 0">
                                    <td
                                        :colspan="detailColumns.length"
                                        class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                    >
                                        Tidak ada detail Cashback.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ filteredDetailRows.length }} baris detail
                    </p>
                </div>
            </section>
        </Modal>

        <Modal :show="actualDetailOpen" max-width="screen" @close="actualDetailOpen = false">
            <section class="max-h-[90vh] overflow-hidden rounded-xl bg-white dark:bg-gray-900">
                <header
                    class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">
                            Detail {{ actualDetailType.toUpperCase() }}
                        </h2>
                        <p class="mt-1 break-all text-sm text-gray-500 dark:text-gray-400">
                            Struk: {{ actualDetailObstruk }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg border border-gray-300 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="actualDetailOpen = false"
                    >
                        Tutup
                    </button>
                </header>

                <p
                    v-if="actualDetailLoading"
                    class="p-8 text-center text-sm text-gray-500 dark:text-gray-400"
                    role="status"
                >
                    Memuat detail...
                </p>
                <p
                    v-else-if="actualDetailError"
                    class="m-5 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-200"
                    role="alert"
                >
                    {{ actualDetailError }}
                </p>
                <div v-else class="space-y-3 p-4">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <label class="sr-only" for="actual-sales-detail-search">
                            Cari pada detail transaksi
                        </label>
                        <input
                            id="actual-sales-detail-search"
                            v-model="actualDetailSearch"
                            type="search"
                            placeholder="Cari di seluruh kolom..."
                            class="min-h-10 w-full rounded-lg border border-gray-300 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                        <button
                            type="button"
                            class="min-h-10 shrink-0 rounded-lg border border-cyan-400 px-3 py-2 text-sm font-semibold text-cyan-800 shadow-[0_0_8px_rgba(34,211,238,0.2)] hover:bg-cyan-50 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950"
                            @click="copyActualDetailRows"
                        >
                            Salin seluruh tabel
                        </button>
                    </div>
                    <p
                        v-if="actualDetailCopyMessage"
                        class="text-sm text-gray-600 dark:text-gray-300"
                        role="status"
                    >
                        {{ actualDetailCopyMessage }}
                    </p>
                    <div
                        class="max-h-[65vh] overflow-auto rounded-lg border border-cyan-300 shadow-[0_0_10px_rgba(34,211,238,0.15)] dark:border-cyan-900 dark:shadow-[0_0_12px_rgba(34,211,238,0.18)]"
                    >
                        <table
                            class="w-full min-w-max border-separate border-spacing-0 text-left text-xs text-gray-800 dark:text-gray-100"
                        >
                            <thead class="sticky top-0 z-10">
                                <tr>
                                    <th
                                        v-for="column in actualDetailColumnsActive"
                                        :key="column.key"
                                        scope="col"
                                        :aria-sort="actualDetailSortAria(column)"
                                        class="whitespace-nowrap border-b border-gray-300 bg-cyan-100 px-3 py-2 font-semibold dark:border-gray-600 dark:bg-slate-800"
                                    >
                                        <button
                                            type="button"
                                            class="flex items-center gap-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500"
                                            :aria-label="`Urutkan ${column.label}, saat ini ${actualDetailSortAria(column)}`"
                                            @click="changeActualDetailSort(column)"
                                        >
                                            {{ column.label }}
                                            <span aria-hidden="true">
                                                {{
                                                    actualDetailSortKey === column.key
                                                        ? actualDetailSortDirection === "ascending"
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
                                    v-for="(row, index) in filteredActualDetailRows"
                                    :key="`${row.nopb}-${row.obi_prdcd ?? row.obi_notrans ?? index}-${index}`"
                                    class="odd:bg-white even:bg-gray-50 dark:odd:bg-gray-900 dark:even:bg-gray-800"
                                >
                                    <td
                                        v-for="column in actualDetailColumnsActive"
                                        :key="column.key"
                                        class="whitespace-nowrap border-b border-gray-100 px-3 py-2 dark:border-gray-700"
                                        :class="
                                            isActualDetailDifference(row, column)
                                                ? 'actual-sales-neon-difference'
                                                : ''
                                        "
                                    >
                                        {{ formatValue(row[column.key], column) }}
                                    </td>
                                </tr>
                                <tr v-if="filteredActualDetailRows.length === 0">
                                    <td
                                        :colspan="actualDetailColumnsActive.length"
                                        class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400"
                                    >
                                        Tidak ada detail untuk struk ini.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ filteredActualDetailRows.length }} baris detail
                    </p>
                </div>
            </section>
        </Modal>
    </AuthenticatedLayout>
</template>
