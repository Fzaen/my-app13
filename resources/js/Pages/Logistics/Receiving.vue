<script setup>
import { computed, nextTick, reactive, ref } from "vue";
import { Head } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import Modal from "@/Components/Modal.vue";
import { copyTextToClipboard } from "@/clipboard";
import { filterAndSortTableRows } from "@/tableUtils";

const props = defineProps({
    supplierRows: {
        type: Array,
        required: true,
    },
    purchaseOrderRows: {
        type: Array,
        required: true,
    },
    itemRows: {
        type: Array,
        required: true,
    },
});

const tabs = reactive([
    { id: "suppliers", label: "Antrian Supplier", rows: props.supplierRows },
    { id: "purchase-orders", label: "List PO", rows: props.purchaseOrderRows },
    { id: "items", label: "List Items", rows: props.itemRows },
]);

const activeTab = ref(tabs[0].id);
const searchInput = ref("");
const supplierReturnSearch = ref("");
const tabButtons = ref([]);
const showSupplierModal = ref(false);
const selectedSupplier = ref(null);
const supplierReturnRows = ref([]);
const supplierReturnLoading = ref(false);
const supplierReturnError = ref("");
const copyMessage = ref("");
const supplierReturnCopyMessage = ref("");
const copyingTable = ref(false);
const refreshingTab = ref("");
const refreshError = ref("");
const sortStates = reactive({
    suppliers: { column: "", direction: "asc" },
    "purchase-orders": { column: "", direction: "asc" },
    items: { column: "", direction: "asc" },
    supplierReturns: { column: "", direction: "asc" },
});
let supplierReturnController = null;

const rowsForTable = (rows, searchInput, table) => {
    return filterAndSortTableRows(rows, searchInput, sortStates[table]);
};

const activeRows = computed(() => {
    const active = tabs.find((tab) => tab.id === activeTab.value);

    return rowsForTable(active?.rows ?? [], searchInput.value, activeTab.value);
});
const itemRows = computed(
    () => tabs.find((tab) => tab.id === "items")?.rows ?? [],
);
const visibleSupplierReturnRows = computed(() =>
    rowsForTable(
        supplierReturnRows.value,
        supplierReturnSearch.value,
        "supplierReturns",
    ),
);

const toggleSort = (table, column) => {
    const state = sortStates[table];

    if (!state) {
        return;
    }

    state.direction =
        state.column === column && state.direction === "asc" ? "desc" : "asc";
    state.column = column;
};

const sortIcon = (table, column) => {
    const state = sortStates[table];

    if (state?.column !== column) {
        return "↕";
    }

    return state.direction === "asc" ? "↑" : "↓";
};

const sortAria = (table, column) => {
    const state = sortStates[table];

    if (state?.column !== column) {
        return "none";
    }

    return state.direction === "asc" ? "ascending" : "descending";
};

const copyTable = async (tableId, message) => {
    const table = document.getElementById(tableId);

    if (!table) {
        message.value = "Tabel tidak ditemukan.";
        return;
    }

    const tableRows = Array.from(table.querySelectorAll("tr")).filter(
        (row) => !row.querySelector("td[colspan]"),
    );
    const bodyRowCount = Array.from(table.tBodies).reduce(
        (count, body) =>
            count +
            Array.from(body.rows).filter(
                (row) => !row.querySelector("td[colspan]"),
            ).length,
        0,
    );
    const rows = tableRows.map((row) =>
        Array.from(row.querySelectorAll("th, td"))
            .map((cell) =>
                (cell.innerText ?? cell.textContent ?? "")
                    .replace(/\s+/g, " ")
                    .trim(),
            )
            .join("\t"),
    );

    copyingTable.value = true;

    try {
        await copyTextToClipboard(rows.join("\n"));
        message.value = `${new Intl.NumberFormat("id-ID").format(bodyRowCount)} baris tabel berhasil disalin.`;
    } catch {
        message.value =
            "Tidak dapat menyalin tabel. Periksa izin clipboard browser.";
    } finally {
        copyingTable.value = false;
    }
};

const itemTotals = computed(() => {
    const totals = {
        qtyPo: 0,
        qtyInvoice: 0,
        qtyBpb: 0,
        bpbCtn: 0,
        percent: 0,
        dpp: 0,
        bpb: 0,
        gross: 0,
        ppn: 0,
    };

    for (const item of itemRows.value) {
        totals.qtyPo += Number(item.tpod_qtypo) || 0;
        totals.qtyInvoice += Number(item.qty_inputpo) || 0;
        totals.qtyBpb += Number(item.qtybpb) || 0;
        totals.bpbCtn += Number(item.bpbctn) || 0;
        totals.percent += Number(item.persen) || 0;
        totals.dpp += Number(item.dpp) || 0;
        totals.bpb += Number(item.rp_bpb) || 0;
        totals.gross += Number(item.mstd_gross) || 0;
        totals.ppn += Number(item.mstd_ppnrph) || 0;
    }

    totals.percent = itemRows.value.length
        ? totals.percent / itemRows.value.length
        : 0;

    return totals;
});

const formatNumber = (value) => {
    if (value === null || value === undefined || value === "") {
        return "—";
    }

    const number = Number(value);

    return Number.isFinite(number)
        ? new Intl.NumberFormat("id-ID", {
              maximumFractionDigits: 2,
          }).format(number)
        : "—";
};

const formatPercent = (value) => {
    const formatted = formatNumber(value);

    return formatted === "—" ? formatted : `${formatted}%`;
};

const statusClass = (status) => {
    if (["SELESAI", "CLOSE"].includes(status)) {
        return "bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200";
    }

    if (status === "IMPORT DCP") {
        return "bg-cyan-100 text-cyan-800 dark:bg-cyan-950 dark:text-cyan-200";
    }

    if (status === "SCAN" || status === "BLM INPUT" || status === "PROSES") {
        return "bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200";
    }

    return "bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200";
};

const activateTab = async (index) => {
    const nextIndex = (index + tabs.length) % tabs.length;
    activeTab.value = tabs[nextIndex].id;
    searchInput.value = "";
    copyMessage.value = "";

    await nextTick();
    tabButtons.value[nextIndex]?.focus();
};

const refreshActiveTab = async () => {
    if (refreshingTab.value) {
        return;
    }

    const tabId = activeTab.value;
    refreshingTab.value = tabId;
    refreshError.value = "";

    try {
        const response = await fetch(
            route("logistics.receiving.data", { tab: tabId }),
            {
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            },
        );

        if (!response.ok) {
            throw new Error(`Data penerimaan gagal dimuat (${response.status}).`);
        }

        const result = await response.json();

        if (!result || !Array.isArray(result.rows)) {
            throw new Error("Format data penerimaan tidak valid.");
        }

        const tab = tabs.find((item) => item.id === tabId);

        if (!tab) {
            throw new Error("Tab penerimaan tidak ditemukan.");
        }

        tab.rows = result.rows;
        copyMessage.value = "";
    } catch (error) {
        console.error("Failed to refresh receiving rows.", error);
        refreshError.value =
            error instanceof Error
                ? error.message
                : "Data penerimaan tidak dapat dimuat.";
    } finally {
        refreshingTab.value = "";
    }
};

const openSupplierReturns = async (supplier) => {
    supplierReturnController?.abort();
    const requestController = new AbortController();
    supplierReturnController = requestController;
    selectedSupplier.value = supplier;
    supplierReturnRows.value = [];
    supplierReturnSearch.value = "";
    supplierReturnError.value = "";
    supplierReturnCopyMessage.value = "";
    supplierReturnLoading.value = true;
    showSupplierModal.value = true;

    try {
        const response = await fetch(
            route("logistics.receiving.supplier-returns", {
                supplier: supplier.id_sup,
            }),
            {
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
                signal: requestController.signal,
            },
        );

        if (!response.ok) {
            throw new Error(`Request retur gagal (${response.status}).`);
        }

        const result = await response.json();

        if (!Array.isArray(result.rows)) {
            throw new Error("Format data retur supplier tidak valid.");
        }

        supplierReturnRows.value = result.rows;
    } catch (error) {
        if (requestController.signal.aborted) {
            return;
        }

        console.error("Failed to load supplier return rows.", error);
        supplierReturnError.value =
            error instanceof Error
                ? error.message
                : "Data retur supplier tidak dapat dimuat.";
    } finally {
        if (supplierReturnController === requestController) {
            supplierReturnLoading.value = false;
        }
    }
};

const closeSupplierModal = () => {
    supplierReturnController?.abort();
    supplierReturnController = null;
    showSupplierModal.value = false;
    selectedSupplier.value = null;
    supplierReturnLoading.value = false;
};
</script>

<template>
    <Head title="Logistik - Penerimaan" />

    <AuthenticatedLayout>
        <div class="px-4 pb-8 pt-4 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-[1800px] space-y-4">
                <section
                    class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6"
                >
                    <div
                        class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
                    >
                        <div
                            class="logistics-tab-list flex w-full gap-2 overflow-x-auto rounded-2xl bg-gray-50 p-2 dark:bg-gray-950 lg:w-fit"
                            role="tablist"
                            aria-label="Bagian penerimaan"
                        >
                            <button
                                v-for="(tab, index) in tabs"
                                :id="`logistics-tab-${tab.id}`"
                                :key="tab.id"
                                :ref="
                                    (element) => {
                                        tabButtons[index] = element;
                                    }
                                "
                                type="button"
                                role="tab"
                                :aria-selected="activeTab === tab.id"
                                :aria-controls="`logistics-panel-${tab.id}`"
                                :tabindex="activeTab === tab.id ? 0 : -1"
                                class="logistics-tab inline-flex shrink-0 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-gray-600 hover:text-cyan-800 dark:text-gray-300 dark:hover:text-cyan-200"
                                :class="
                                    activeTab === tab.id
                                        ? 'text-cyan-800 dark:text-cyan-200'
                                        : ''
                                "
                                @click="activeTab = tab.id"
                                @keydown.arrow-right.prevent="
                                    activateTab(index + 1)
                                "
                                @keydown.arrow-left.prevent="
                                    activateTab(index - 1)
                                "
                                @keydown.home.prevent="activateTab(0)"
                                @keydown.end.prevent="
                                    activateTab(tabs.length - 1)
                                "
                            >
                                {{ tab.label }}
                                <span
                                    class="logistics-tab-count rounded-full px-2 py-0.5 text-xs font-bold"
                                >
                                    {{ tab.rows.length }}
                                </span>
                            </button>
                        </div>
                        <div class="flex w-full flex-col gap-2 sm:flex-row sm:flex-nowrap lg:w-auto">
                            <button
                                type="button"
                                class="inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-xl border border-cyan-300 px-3 py-2 text-sm font-bold text-cyan-800 transition hover:bg-cyan-50 disabled:cursor-wait disabled:opacity-60 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950 sm:w-auto"
                                :disabled="refreshingTab !== ''"
                                :aria-label="`Muat ulang ${tabs.find((tab) => tab.id === activeTab)?.label ?? 'data'}`"
                                @click="refreshActiveTab"
                            >
                                <svg
                                    class="h-4 w-4"
                                    :class="refreshingTab === activeTab ? 'animate-spin' : ''"
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    aria-hidden="true"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M20 7v5h-5M4 17v-5h5m10.5-2A7 7 0 0 0 6 6.5L4 9m16 6-2 2.5A7 7 0 0 1 4.5 14"
                                    />
                                </svg>
                                {{ refreshingTab === activeTab ? "Memuat..." : "Refresh" }}
                            </button>
                            <label class="relative block w-full sm:w-64 sm:flex-none">
                                <span class="sr-only">Cari di tabel aktif</span>
                                <svg
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                    aria-hidden="true"
                                >
                                    <circle cx="11" cy="11" r="7" />
                                    <path
                                        stroke-linecap="round"
                                        d="m16 16 4 4"
                                    />
                                </svg>
                                <input
                                    v-model="searchInput"
                                    type="search"
                                    placeholder="Cari supplier, PO, PLU..."
                                    class="w-full rounded-xl border-gray-300 py-2.5 pl-10 pr-3 text-sm shadow-sm focus:border-cyan-500 focus:ring-cyan-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                                />
                            </label>
                            <button
                                type="button"
                                class="min-h-10 w-full shrink-0 whitespace-nowrap rounded-xl border border-cyan-300 px-4 py-2 text-sm font-bold text-cyan-800 transition hover:bg-cyan-50 disabled:cursor-wait disabled:opacity-60 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950 sm:w-auto"
                                :disabled="copyingTable"
                                @click="copyTable(`logistics-table-${activeTab}`, copyMessage)"
                            >
                                {{ copyingTable ? "Menyalin..." : "Salin seluruh tabel" }}
                            </button>
                        </div>
                    </div>
                    <p
                        v-if="refreshError"
                        class="text-sm text-red-700 dark:text-red-300"
                        role="alert"
                    >
                        {{ refreshError }}
                    </p>
                    <p
                        v-if="copyMessage"
                        class="text-sm text-cyan-800 dark:text-cyan-200"
                        role="status"
                        aria-live="polite"
                    >
                        {{ copyMessage }}
                    </p>

                    <section
                        v-show="activeTab === 'suppliers'"
                        id="logistics-panel-suppliers"
                        role="tabpanel"
                        aria-labelledby="logistics-tab-suppliers"
                        tabindex="0"
                        class="overflow-hidden rounded-xl border border-gray-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:border-gray-700"
                    >
                        <div class="overflow-x-auto">
                            <table id="logistics-table-suppliers" class="w-full min-w-[32rem] table-fixed text-[10px] leading-tight sm:min-w-[760px] sm:text-sm">
                                <colgroup>
                                    <col class="w-[11%]" />
                                    <col class="w-[17%]" />
                                    <col class="w-[18%]" />
                                    <col class="w-[38%]" />
                                    <col class="w-[16%]" />
                                </colgroup>
                                <thead
                                    class="bg-cyan-50 text-left text-[9px] uppercase tracking-normal text-gray-600 dark:bg-gray-800 dark:text-gray-300 sm:text-xs sm:tracking-wide"
                                >
                                    <tr>
                                        <th
                                            v-for="column in [
                                                ['nobtc', 'No. Antrian'],
                                                ['cheker', 'Status'],
                                                ['id_sup', 'Kode Supplier'],
                                                ['sup_namasupplier', 'Nama Supplier'],
                                                ['pic', 'PIC'],
                                            ]"
                                            :key="column[0]"
                                            class="cursor-pointer select-none whitespace-nowrap px-2 py-2 sm:px-4 sm:py-3"
                                            :aria-sort="sortAria('suppliers', column[0])"
                                            tabindex="0"
                                            @click="toggleSort('suppliers', column[0])"
                                            @keydown.enter.prevent="toggleSort('suppliers', column[0])"
                                            @keydown.space.prevent="toggleSort('suppliers', column[0])"
                                        >
                                            {{ column[1] }}
                                            <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon('suppliers', column[0]) }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="row in activeRows"
                                        :key="row.nobtc"
                                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                    >
                                        <td
                                            class="whitespace-nowrap px-2 py-2 font-semibold text-gray-900 dark:text-white sm:px-4 sm:py-3"
                                        >
                                            {{ row.nobtc }}
                                        </td>
                                        <td class="whitespace-nowrap px-2 py-2 sm:px-4 sm:py-3">
                                            <span
                                                class="inline-flex rounded-full px-1.5 py-0.5 text-[9px] font-bold sm:px-2.5 sm:py-1 sm:text-xs"
                                                :class="statusClass(row.cheker)"
                                            >
                                                {{ row.cheker }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-2 py-2 sm:px-4 sm:py-3">
                                            <button
                                                type="button"
                                                class="font-semibold text-cyan-700 underline decoration-cyan-300 underline-offset-4 hover:text-cyan-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:text-cyan-300 dark:hover:text-cyan-100"
                                                @click="
                                                    openSupplierReturns(row)
                                                "
                                            >
                                                {{ row.id_sup }}
                                            </button>
                                        </td>
                                        <td class="max-w-[12rem] break-words px-2 py-2 text-[10px] leading-tight text-gray-700 dark:text-gray-200 sm:max-w-none sm:whitespace-nowrap sm:px-4 sm:py-3 sm:text-sm">
                                            {{ row.sup_namasupplier || "—" }}
                                        </td>
                                        <td class="whitespace-nowrap px-2 py-2 text-gray-700 dark:text-gray-200 sm:px-4 sm:py-3">
                                            {{ row.pic }}
                                        </td>
                                    </tr>
                                    <tr v-if="activeRows.length === 0">
                                        <td
                                            colspan="5"
                                            class="px-4 py-10 text-center text-gray-500"
                                        >
                                            Tidak ada antrian supplier yang cocok.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section
                        v-show="activeTab === 'purchase-orders'"
                        id="logistics-panel-purchase-orders"
                        role="tabpanel"
                        aria-labelledby="logistics-tab-purchase-orders"
                        tabindex="0"
                        class="overflow-hidden rounded-xl border border-gray-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:border-gray-700"
                    >
                        <div class="overflow-x-auto">
                            <table id="logistics-table-purchase-orders" class="w-full min-w-[1250px] text-sm">
                                <thead
                                    class="bg-cyan-50 text-left text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                >
                                    <tr>
                                        <th
                                            v-for="column in [
                                                ['antrian', 'Antrian'],
                                                ['recid', 'Status'],
                                                ['urut', 'Urut'],
                                                ['po', 'PO'],
                                                ['po_tgl', 'Tgl PO'],
                                                ['po_exp', 'Exp PO'],
                                                ['rp_dpo', 'Rp PO', true],
                                                ['no_bpb', 'No. BPB'],
                                                ['rp_bpb', 'Rp BPB', true],
                                                ['id_sup', 'Kode Supplier'],
                                                ['sup_namasupplier', 'Supplier'],
                                            ]"
                                            :key="column[0]"
                                            class="cursor-pointer select-none px-3 py-3"
                                            :class="column[2] ? 'text-right' : ''"
                                            :aria-sort="sortAria('purchase-orders', column[0])"
                                            tabindex="0"
                                            @click="toggleSort('purchase-orders', column[0])"
                                            @keydown.enter.prevent="toggleSort('purchase-orders', column[0])"
                                            @keydown.space.prevent="toggleSort('purchase-orders', column[0])"
                                        >
                                            {{ column[1] }}
                                            <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon('purchase-orders', column[0]) }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, index) in activeRows"
                                        :key="`${row.po}-${row.no_bpb}-${index}`"
                                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                    >
                                        <td class="whitespace-nowrap px-3 py-3">{{ row.antrian }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold"
                                                :class="statusClass(row.recid)"
                                            >
                                                {{ row.recid || "—" }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ row.urut }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 font-medium">{{ row.po }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ row.po_tgl }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ row.po_exp }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right">{{ formatNumber(row.rp_dpo) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ row.no_bpb || "—" }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-right">{{ formatNumber(row.rp_bpb) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ row.id_sup }}</td>
                                        <td class="px-3 py-3">{{ row.sup_namasupplier }}</td>
                                    </tr>
                                    <tr v-if="activeRows.length === 0">
                                        <td
                                            colspan="11"
                                            class="px-4 py-10 text-center text-gray-500"
                                        >
                                            Tidak ada purchase order yang cocok.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section
                        v-show="activeTab === 'items'"
                        id="logistics-panel-items"
                        role="tabpanel"
                        aria-labelledby="logistics-tab-items"
                        tabindex="0"
                        class="overflow-hidden rounded-xl border border-gray-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:border-gray-700"
                    >
                        <div class="overflow-x-auto">
                            <table id="logistics-table-items" class="w-full min-w-[1900px] text-xs">
                                <thead
                                    class="bg-cyan-50 text-left uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                                >
                                    <tr>
                                        <th
                                            v-for="column in [
                                                ['ket', 'Status'],
                                                ['barkos', 'Barkos'],
                                                ['id_sup', 'Supplier'],
                                                ['prdcd', 'PLU'],
                                                ['prd_deskripsipanjang', 'Deskripsi'],
                                                ['nopo', 'No. PO'],
                                                ['no_bpb', 'No. BPB'],
                                                ['antrian', 'Antrian'],
                                                ['urutpo', 'Urut PO'],
                                                ['acost', 'Acost', true],
                                                ['hrg_beli', 'Harga Beli', true],
                                                ['tpod_qtypo', 'Qty PO', true],
                                                ['qty_inputpo', 'Qty Faktur', true],
                                                ['qtybpb', 'Qty BPB', true],
                                                ['bpbctn', 'BPB Ctn', true],
                                                ['persen', 'P%', true],
                                                ['dpp', 'DPP', true],
                                                ['rp_bpb', 'Rp BPB', true],
                                                ['mstd_gross', 'Gross', true],
                                                ['mstd_ppnrph', 'PPN', true],
                                            ]"
                                            :key="column[0]"
                                            class="cursor-pointer select-none px-3 py-3"
                                            :class="column[2] ? 'text-right' : ''"
                                            :aria-sort="sortAria('items', column[0])"
                                            tabindex="0"
                                            @click="toggleSort('items', column[0])"
                                            @keydown.enter.prevent="toggleSort('items', column[0])"
                                            @keydown.space.prevent="toggleSort('items', column[0])"
                                        >
                                            {{ column[1] }}
                                            <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon('items', column[0]) }}</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(row, index) in activeRows"
                                        :key="`${row.nopo}-${row.no_bpb}-${row.prdcd}-${index}`"
                                        class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                    >
                                        <td class="whitespace-nowrap px-3 py-2">
                                            <span
                                                class="inline-flex rounded-full px-2 py-1 text-[10px] font-bold"
                                                :class="statusClass(row.ket)"
                                            >
                                                {{ row.ket }}
                                            </span>
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ row.barkos || "—" }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ row.id_sup }}</td>
                                        <td
                                            class="whitespace-nowrap px-3 py-2 font-semibold"
                                            :class="
                                                row.produk === 'BARU'
                                                    ? 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-100'
                                                    : 'text-cyan-800 dark:text-cyan-200'
                                            "
                                        >
                                            {{ row.prdcd }}
                                        </td>
                                        <td
                                            class="min-w-52 px-3 py-2"
                                            :class="
                                                row.produk === 'BARU'
                                                    ? 'bg-amber-50 font-semibold dark:bg-amber-950/50'
                                                    : ''
                                            "
                                        >
                                            {{ row.prd_deskripsipanjang }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ row.nopo }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ row.no_bpb || "—" }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ row.antrian }}</td>
                                        <td class="whitespace-nowrap px-3 py-2">{{ row.urutpo }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.acost) }}</td>
                                        <td
                                            class="whitespace-nowrap px-3 py-2 text-right"
                                            :class="
                                                Number(row.hrg_beli) > Number(row.acost)
                                                    ? 'bg-red-100 font-bold text-red-800 dark:bg-red-950 dark:text-red-200'
                                                    : ''
                                            "
                                        >
                                            {{ formatNumber(row.hrg_beli) }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.tpod_qtypo) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.qty_inputpo) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.qtybpb) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.bpbctn) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatPercent(row.persen) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.dpp) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.rp_bpb) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.mstd_gross) }}</td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">{{ formatNumber(row.mstd_ppnrph) }}</td>
                                    </tr>
                                    <tr v-if="activeRows.length === 0">
                                        <td
                                            colspan="20"
                                            class="px-4 py-10 text-center text-gray-500"
                                        >
                                            Tidak ada item penerimaan yang cocok.
                                        </td>
                                    </tr>
                                </tbody>
                                <tfoot
                                    v-if="itemRows.length > 0"
                                    class="border-t-2 border-cyan-200 bg-gray-900 text-right font-bold text-white dark:border-cyan-900"
                                >
                                    <tr>
                                        <td colspan="11" class="px-3 py-3 text-left">
                                            TOTAL
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.qtyPo) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.qtyInvoice) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.qtyBpb) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.bpbCtn) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatPercent(itemTotals.percent) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.dpp) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.bpb) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.gross) }}</td>
                                        <td class="whitespace-nowrap px-3 py-3">{{ formatNumber(itemTotals.ppn) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>
                </section>
            </div>
        </div>

        <Modal
            :show="showSupplierModal"
            max-width="7xl"
            aria-labelledby="supplier-return-title"
            @close="closeSupplierModal"
        >
            <section class="space-y-4 p-5 dark:bg-gray-900 sm:p-6">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p
                            class="text-xs font-bold uppercase tracking-[0.2em] text-cyan-700 dark:text-cyan-300"
                        >
                            Retur Supplier
                        </p>
                        <h2
                            id="supplier-return-title"
                            class="mt-1 text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            {{ selectedSupplier?.sup_namasupplier || "Detail Supplier" }}
                        </h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Kode {{ selectedSupplier?.id_sup || "—" }} · Stok
                            lokasi 02 yang masih tersedia.
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg px-3 py-2 text-sm font-semibold text-gray-600 hover:bg-gray-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 dark:text-gray-300 dark:hover:bg-gray-800"
                        @click="closeSupplierModal"
                    >
                        Tutup
                    </button>
                </div>

                <p
                    v-if="supplierReturnLoading"
                    role="status"
                    class="rounded-xl bg-cyan-50 px-4 py-8 text-center text-sm text-cyan-800 dark:bg-cyan-950 dark:text-cyan-100"
                >
                    Memuat detail retur supplier...
                </p>
                <p
                    v-else-if="supplierReturnError"
                    role="alert"
                    class="rounded-xl bg-red-50 px-4 py-5 text-sm text-red-800 dark:bg-red-950 dark:text-red-100"
                >
                    {{ supplierReturnError }}
                </p>
                <div v-else class="space-y-3">
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <input
                            v-model="supplierReturnSearch"
                            type="search"
                            aria-label="Cari pada tabel retur supplier"
                            placeholder="Cari PLU, deskripsi, status..."
                            class="min-h-10 w-full rounded-xl border border-cyan-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-[0_0_10px_rgba(34,211,238,0.15)] outline-none focus:border-cyan-400 focus:ring-2 focus:ring-cyan-400/40 dark:border-cyan-900 dark:bg-gray-950 dark:text-white"
                        />
                        <button
                            type="button"
                            class="min-h-10 shrink-0 rounded-xl border border-cyan-300 px-4 py-2 text-sm font-bold text-cyan-800 transition hover:bg-cyan-50 disabled:cursor-wait disabled:opacity-60 dark:border-cyan-800 dark:text-cyan-200 dark:hover:bg-cyan-950"
                            :disabled="copyingTable"
                            @click="copyTable('supplier-return-table', supplierReturnCopyMessage)"
                        >
                            {{ copyingTable ? "Menyalin..." : "Salin seluruh tabel" }}
                        </button>
                    </div>
                    <p
                        v-if="supplierReturnCopyMessage"
                        class="text-sm text-cyan-800 dark:text-cyan-200"
                        role="status"
                        aria-live="polite"
                    >
                        {{ supplierReturnCopyMessage }}
                    </p>
                    <div class="max-h-[65vh] overflow-auto rounded-xl border border-gray-200 dark:border-gray-700">
                        <table id="supplier-return-table" class="w-full min-w-[900px] text-sm">
                            <thead
                                class="sticky top-0 bg-cyan-50 text-left text-xs uppercase tracking-wide text-gray-600 dark:bg-gray-800 dark:text-gray-300"
                            >
                                <tr>
                                    <th
                                        v-for="column in [
                                            ['plu', 'PLU'],
                                            ['desk', 'Deskripsi'],
                                            ['kodesupplier', 'Kode Supplier'],
                                            ['namasupplier', 'Nama Supplier'],
                                            ['stock', 'Stok', true],
                                            ['status', 'Status'],
                                            ['ket', 'Keterangan'],
                                        ]"
                                        :key="column[0]"
                                        class="cursor-pointer select-none px-3 py-3"
                                        :class="column[2] ? 'text-right' : ''"
                                        :aria-sort="sortAria('supplierReturns', column[0])"
                                        tabindex="0"
                                        @click="toggleSort('supplierReturns', column[0])"
                                        @keydown.enter.prevent="toggleSort('supplierReturns', column[0])"
                                        @keydown.space.prevent="toggleSort('supplierReturns', column[0])"
                                    >
                                        {{ column[1] }}
                                        <span class="ml-1 text-cyan-700 dark:text-cyan-300" aria-hidden="true">{{ sortIcon('supplierReturns', column[0]) }}</span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="row in visibleSupplierReturnRows"
                                    :key="row.plu"
                                    class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-800 dark:odd:bg-gray-900 dark:even:bg-gray-800/60"
                                >
                                    <td class="whitespace-nowrap px-3 py-3 font-semibold">{{ row.plu }}</td>
                                    <td class="min-w-56 px-3 py-3">{{ row.desk }}</td>
                                    <td class="whitespace-nowrap px-3 py-3">{{ row.kodesupplier }}</td>
                                    <td class="px-3 py-3">{{ row.namasupplier }}</td>
                                    <td class="whitespace-nowrap px-3 py-3 text-right">{{ formatNumber(row.stock) }}</td>
                                    <td class="px-3 py-3">{{ row.status || "—" }}</td>
                                    <td class="px-3 py-3">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold"
                                            :class="
                                                row.ket === 'BISA'
                                                    ? statusClass('SELESAI')
                                                    : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-200'
                                            "
                                        >
                                            {{ row.ket }}
                                        </span>
                                    </td>
                                </tr>
                                <tr v-if="visibleSupplierReturnRows.length === 0">
                                    <td
                                        colspan="7"
                                        class="px-4 py-10 text-center text-gray-500"
                                    >
                                        Tidak ada stok retur supplier yang cocok.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </Modal>
    </AuthenticatedLayout>
</template>
