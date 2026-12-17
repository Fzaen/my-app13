<script setup>
import { computed, reactive, ref, watch } from "vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, router, usePage } from "@inertiajs/vue3";
import { copyTextToClipboard } from "@/clipboard";
import { filterAndSortTableRows } from "@/tableUtils";

const props = defineProps({
    noTrx: {
        type: String,
        required: true,
    },
    results: {
        type: Object,
        required: true,
    },
});

const query = ref(props.noTrx);
const loading = ref(false);
const page = usePage();
const validationErrors = computed(() =>
    Object.values(page.props.errors ?? {}).flat(),
);
const tableKeys = [
    "awb",
    "serahTerima",
    "createLogs",
    "handoverLogs",
    "apiLogs",
    "dsp",
];
const tableControls = reactive(
    Object.fromEntries(
        tableKeys.map((key) => [
            key,
            {
                search: "",
                sort: { column: "", direction: "asc" },
                copyMessage: "",
            },
        ]),
    ),
);
const tableSectionRefs = new Map();
const activeTableSection = ref("");
const tableSections = [
    {
        key: "awb",
        title: "1. AWB IPP",
        description:
            "Memeriksa nomor AWB dan awi_noorder. awi_noorder dengan awalan A setelah recreate merupakan kondisi normal.",
    },
    {
        key: "serahTerima",
        title: "2. Data Serah Terima",
        description: "Data proses sertim yang tercatat untuk nomor transaksi ini.",
    },
    {
        key: "createLogs",
        title: "3. Log Create AWB",
        description: "Riwayat permintaan dan response pembuatan AWB.",
    },
    {
        key: "handoverLogs",
        title: "4. Log Serah Terima / PIN",
        description:
            "Riwayat log yang terkait dengan pickup PIN A. Baris PIN B dan response-nya ditampilkan jika ditemukan.",
    },
    {
        key: "apiLogs",
        title: "5. Log API Sertim Driver",
        description:
            "Jika seluruh baris tidak memiliki nama_driver, sertim driver belum tercatat.",
    },
    {
        key: "dsp",
        title: "6. Data DSP / No. Listing",
        description: "Memeriksa apakah no. listing kasir sudah dibuat.",
    },
];
const columnLabels = {
    awi_noawb: "No. AWB",
    awi_nopb: "No. PB",
    awi_noorder: "No. Order",
    awi_tglorder: "Tanggal Order",
    awi_kodemember: "Kode Member",
    awi_status: "Status AWB",
    sti_noorder: "No. Order",
    sti_tipeproses: "Tipe Proses",
    sti_pin: "PIN",
    sti_noserahterima: "No. Serah Terima",
    nama_driver: "Nama Driver",
    dsp_nolisting: "No. Listing",
    pin: "PIN Log",
    result_code: "Kode Response",
    response_message: "Pesan Response",
};

watch(
    () => props.noTrx,
    (value) => {
        query.value = value;
    },
);

const search = () => {
    router.get(
        route("info.sertim-ipp"),
        { no_trx: query.value.trim() },
        {
            preserveScroll: true,
            onStart: () => {
                loading.value = true;
            },
            onFinish: () => {
                loading.value = false;
            },
        },
    );
};

const rowsFor = (key) => props.results[key] ?? [];
const columnsFor = (key) => Object.keys(rowsFor(key)[0] ?? {});
const registerTableSection = (key, element) => {
    if (element) {
        tableSectionRefs.set(key, element);
    } else {
        tableSectionRefs.delete(key);
    }
};
const focusTableSection = (key) => {
    const section = tableSectionRefs.get(key);

    if (!section) {
        return;
    }

    activeTableSection.value = key;
    section.focus({ preventScroll: true });
    section.scrollIntoView({ behavior: "smooth", block: "start" });
};
const displayedRows = (key) =>
    filterAndSortTableRows(
        rowsFor(key),
        tableControls[key].search,
        tableControls[key].sort,
    );
const columnLabel = (key) =>
    columnLabels[key] ??
    key.replaceAll("_", " ").replace(/\b\w/g, (letter) => letter.toUpperCase());
const formatValue = (value) => {
    if (value === null || value === undefined || value === "") {
        return "-";
    }

    return typeof value === "object" ? JSON.stringify(value) : String(value);
};
const formatClipboardValue = (value) => {
    const text = formatValue(value).replace(/\r?\n/g, " ");

    return /[\t"]/.test(text) ? `"${text.replaceAll('"', '""')}"` : text;
};
const toggleSort = (sectionKey, column) => {
    const sort = tableControls[sectionKey].sort;
    tableControls[sectionKey].sort = {
        column,
        direction:
            sort.column === column && sort.direction === "asc" ? "desc" : "asc",
    };
};
const sortDirection = (sectionKey, column) => {
    const sort = tableControls[sectionKey].sort;

    return sort.column !== column
        ? "none"
        : sort.direction === "asc"
          ? "ascending"
          : "descending";
};
const sortIcon = (sectionKey, column) => {
    const sort = tableControls[sectionKey].sort;

    return sort.column !== column ? "↕" : sort.direction === "asc" ? "↑" : "↓";
};

const duplicateAwbOrderNumbers = computed(() => {
    const counts = new Map();

    for (const row of rowsFor("awb")) {
        const orderNumber = String(row.awi_noorder ?? "").trim();

        if (orderNumber !== "") {
            counts.set(orderNumber, (counts.get(orderNumber) ?? 0) + 1);
        }
    }

    return [...counts.entries()]
        .filter(([, count]) => count > 1)
        .map(([orderNumber]) => orderNumber);
});
const duplicateAwbOrderSet = computed(
    () => new Set(duplicateAwbOrderNumbers.value),
);
const hasDriverName = computed(() =>
    rowsFor("apiLogs").some(
        (row) => String(row.nama_driver ?? "").trim() !== "",
    ),
);
const pinBLogs = computed(() =>
    rowsFor("handoverLogs").filter(
        (row) => String(row.pin ?? "").trim().toUpperCase() === "B",
    ),
);
const hasListing = computed(() =>
    rowsFor("dsp").some(
        (row) => {
            const listingNumber = String(row.dsp_nolisting ?? "")
                .trim()
                .toUpperCase();

            return listingNumber !== "" && listingNumber !== "NULL";
        },
    ),
);
const statusCards = computed(() => {
    if (!props.noTrx) {
        return [];
    }

    const duplicateOrders = duplicateAwbOrderNumbers.value;

    return [
        {
            sectionKey: "awb",
            title: "Pemeriksaan AWB",
            message:
                rowsFor("awb").length === 0
                    ? "Data AWB tidak ditemukan."
                    : duplicateOrders.length > 0
                      ? `awi_noorder duplikat: ${duplicateOrders.join(", ")}.`
                      : "AWB ditemukan; no_order berbeda, termasuk awalan A setelah recreate, dianggap normal.",
            issue: rowsFor("awb").length === 0 || duplicateOrders.length > 0,
        },
        {
            sectionKey: "serahTerima",
            title: "Data Serah Terima",
            message:
                rowsFor("serahTerima").length > 0
                    ? `${rowsFor("serahTerima").length} baris data serah terima ditemukan.`
                    : "Data serah terima belum ditemukan.",
            issue: rowsFor("serahTerima").length === 0,
        },
        {
            sectionKey: "createLogs",
            title: "Log Create AWB",
            message:
                rowsFor("createLogs").length > 0
                    ? `${rowsFor("createLogs").length} baris log ditemukan.`
                    : "Log Create AWB belum ditemukan.",
            issue: rowsFor("createLogs").length === 0,
        },
        {
            sectionKey: "apiLogs",
            title: "Sertim Driver",
            message: hasDriverName.value
                ? "Nama driver sudah tercatat; sertim driver aman."
                : "Belum sertim driver: tidak ada nama_driver pada hasil log.",
            issue: !hasDriverName.value,
        },
        {
            sectionKey: "handoverLogs",
            title: "Riwayat PIN B",
            message:
                pinBLogs.value.length > 0
                    ? `${pinBLogs.value.length} log PIN B ditemukan. Periksa kode dan pesan response pada tabel log.`
                    : "Belum ditemukan log PIN B pada hasil pencarian.",
            issue: false,
        },
        {
            sectionKey: "dsp",
            title: "No. Listing Kasir",
            message: hasListing.value
                ? "No. listing sudah dibuat."
                : "No. listing belum ditemukan; periksa proses kasir.",
            issue: !hasListing.value,
        },
    ];
});

const rowHasDuplicateAwb = (sectionKey, row) =>
    sectionKey === "awb" &&
    duplicateAwbOrderSet.value.has(String(row.awi_noorder ?? "").trim());

const copyTable = async (sectionKey) => {
    const columns = columnsFor(sectionKey);
    const rows = displayedRows(sectionKey);
    const text = [
        columns.map(columnLabel).join("\t"),
        ...rows.map((row) =>
            columns.map((column) => formatClipboardValue(row[column])).join("\t"),
        ),
    ].join("\r\n");

    try {
        await copyTextToClipboard(text);
        tableControls[sectionKey].copyMessage = `${rows.length} baris berhasil disalin.`;
    } catch (error) {
        tableControls[sectionKey].copyMessage =
            error instanceof Error
                ? `Gagal menyalin tabel: ${error.message}`
                : "Gagal menyalin tabel. Periksa izin clipboard browser.";
    }
};
</script>

<template>
    <Head title="Info - Detail Sertim IPP" />

    <AuthenticatedLayout>
        <div
            class="min-h-[calc(100dvh-4rem)] space-y-3 px-2 py-3 sm:px-3 lg:px-4"
        >
            <section
                class="rounded-xl border border-gray-300 bg-white p-3 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-4"
            >
                <div class="mb-3">
                    <h1 class="text-lg font-bold text-gray-900 dark:text-gray-100">
                        Detail Sertim IPP
                    </h1>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        Masukkan nomor transaksi untuk memeriksa AWB, serah terima,
                        log driver, dan no. listing.
                    </p>
                </div>

                <form
                    class="grid gap-2 rounded-lg border border-gray-200 bg-gray-50 p-3 dark:border-gray-700 dark:bg-gray-800/60 sm:grid-cols-[minmax(12rem,1fr)_auto]"
                    @submit.prevent="search"
                >
                    <div class="min-w-0">
                        <label
                            for="sertim-no-trx"
                            class="mb-1 block text-xs font-semibold text-gray-700 dark:text-gray-300"
                        >
                            NO. TRANSAKSI
                        </label>
                        <input
                            id="sertim-no-trx"
                            v-model="query"
                            type="search"
                            inputmode="numeric"
                            maxlength="32"
                            autocomplete="off"
                            placeholder="Contoh: 4681310"
                            class="w-full rounded-md border-gray-300 text-gray-900 shadow-sm focus:border-cyan-600 focus:ring-cyan-600 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                        />
                    </div>
                    <button
                        type="submit"
                        :disabled="loading"
                        class="min-h-11 rounded-md bg-cyan-700 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-800 focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60 dark:focus:ring-offset-gray-900 sm:self-end"
                    >
                        {{ loading ? "Memuat..." : "Cari" }}
                    </button>
                </form>

                <div
                    v-if="validationErrors.length > 0"
                    class="mt-3 rounded-lg border-2 border-red-500 bg-red-50 p-3 text-sm font-semibold text-red-800 shadow-[0_0_14px_rgba(239,68,68,0.3)] dark:border-red-400 dark:bg-red-950/40 dark:text-red-200"
                    role="alert"
                >
                    {{ validationErrors.join(" ") }}
                </div>

                <p
                    v-if="!noTrx"
                    class="mt-3 rounded-lg border border-cyan-200 bg-cyan-50 p-3 text-sm text-cyan-900 dark:border-cyan-900 dark:bg-cyan-950/40 dark:text-cyan-100"
                >
                    Masukkan nomor transaksi lalu tekan Enter atau pilih Cari.
                </p>

                <div
                    v-else
                    class="mt-3 grid gap-2 sm:grid-cols-2 xl:grid-cols-3"
                    aria-live="polite"
                >
                    <button
                        v-for="card in statusCards"
                        :key="card.title"
                        type="button"
                        class="w-full rounded-lg border p-3 text-left transition hover:brightness-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-cyan-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-900"
                        :class="
                            card.issue
                                ? 'border-2 border-red-500 bg-red-50 text-red-800 shadow-[0_0_14px_rgba(239,68,68,0.28)] dark:border-red-400 dark:bg-red-950/40 dark:text-red-200'
                                : 'border-green-300 bg-green-50 text-green-900 dark:border-green-800 dark:bg-green-950/30 dark:text-green-200'
                        "
                        :aria-controls="`sertim-table-${card.sectionKey}`"
                        @click="focusTableSection(card.sectionKey)"
                    >
                        <span
                            class="block text-sm font-bold"
                            role="heading"
                            aria-level="2"
                        >
                            {{ card.title }}
                        </span>
                        <span class="mt-1 block text-sm">
                            {{ card.message }}
                        </span>
                        <span class="sr-only">
                            Klik untuk fokus ke tabel {{ card.title }}.
                        </span>
                    </button>
                </div>
            </section>

            <template v-if="noTrx">
                <section
                    v-for="section in tableSections"
                    :key="section.key"
                    :id="`sertim-table-${section.key}`"
                    :ref="
                        (element) =>
                            registerTableSection(section.key, element)
                    "
                    tabindex="-1"
                    class="scroll-mt-24 rounded-xl border border-gray-300 bg-white p-3 shadow-sm focus:outline-none dark:border-gray-700 dark:bg-gray-900 sm:p-4"
                    :class="
                        activeTableSection === section.key
                            ? 'ring-2 ring-cyan-500 shadow-[0_0_18px_rgba(6,182,212,0.35)]'
                            : ''
                    "
                >
                    <div
                        class="mb-3 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between"
                    >
                        <div>
                            <h2 class="font-bold text-gray-900 dark:text-gray-100">
                                {{ section.title }}
                            </h2>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                {{ section.description }}
                            </p>
                        </div>
                        <span
                            class="text-xs font-medium text-gray-500 dark:text-gray-400"
                        >
                            {{ displayedRows(section.key).length }} baris ditampilkan
                        </span>
                    </div>

                    <div
                        class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center"
                    >
                        <label class="min-w-0 grow">
                            <span class="sr-only">
                                Cari pada tabel {{ section.title }}
                            </span>
                            <input
                                v-model="tableControls[section.key].search"
                                type="search"
                                class="min-h-11 w-full rounded-md border-gray-300 text-sm text-gray-900 shadow-sm focus:border-cyan-600 focus:ring-cyan-600 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100"
                                :placeholder="`Cari pada tabel ${section.title}`"
                            />
                        </label>
                        <button
                            type="button"
                            class="min-h-11 shrink-0 rounded-md border border-cyan-700 px-4 py-2 text-sm font-semibold text-cyan-800 transition hover:bg-cyan-50 focus:outline-none focus:ring-2 focus:ring-cyan-500 dark:border-cyan-500 dark:text-cyan-200 dark:hover:bg-cyan-950/50"
                            @click="copyTable(section.key)"
                        >
                            Salin seluruh tabel
                        </button>
                    </div>
                    <p
                        v-if="tableControls[section.key].copyMessage"
                        class="mb-2 text-sm text-gray-600 dark:text-gray-300"
                        role="status"
                    >
                        {{ tableControls[section.key].copyMessage }}
                    </p>

                    <div
                        v-if="rowsFor(section.key).length > 0"
                        class="touch-pan-x overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700"
                        tabindex="0"
                        :aria-label="`Tabel ${section.title}; geser secara horizontal untuk melihat semua kolom`"
                    >
                        <table
                            class="min-w-full divide-y divide-gray-200 text-left text-xs dark:divide-gray-700 sm:text-sm"
                        >
                            <thead
                                class="bg-gray-50 text-gray-700 dark:bg-gray-800 dark:text-gray-200"
                            >
                                <tr>
                                    <th
                                        v-for="column in columnsFor(section.key)"
                                        :key="column"
                                        class="whitespace-nowrap px-3 py-2 font-semibold"
                                        :aria-sort="
                                            sortDirection(section.key, column)
                                        "
                                        scope="col"
                                    >
                                        <button
                                            type="button"
                                            class="inline-flex min-h-9 items-center gap-1 text-left hover:text-cyan-700 focus:outline-none focus-visible:rounded focus-visible:ring-2 focus-visible:ring-cyan-600 dark:hover:text-cyan-300"
                                            @click="toggleSort(section.key, column)"
                                        >
                                            {{ columnLabel(column) }}
                                            <span aria-hidden="true">
                                                {{ sortIcon(section.key, column) }}
                                            </span>
                                            <span class="sr-only">
                                                {{
                                                    sortDirection(
                                                        section.key,
                                                        column,
                                                    ) === "ascending"
                                                        ? "Urut naik"
                                                        : sortDirection(
                                                                section.key,
                                                                column,
                                                            ) === "descending"
                                                          ? "Urut turun"
                                                          : "Belum diurutkan"
                                                }}
                                            </span>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody
                                class="divide-y divide-gray-100 bg-white text-gray-800 dark:divide-gray-800 dark:bg-gray-900 dark:text-gray-200"
                            >
                                <tr
                                    v-for="(row, rowIndex) in displayedRows(
                                        section.key,
                                    )"
                                    :key="`${section.key}-${rowIndex}`"
                                    :class="
                                        rowHasDuplicateAwb(section.key, row)
                                            ? 'bg-red-50 text-red-800 outline outline-2 -outline-offset-2 outline-red-500 shadow-[inset_0_0_12px_rgba(239,68,68,0.14)] dark:bg-red-950/50 dark:text-red-200 dark:outline-red-400'
                                            : 'hover:bg-gray-50 dark:hover:bg-gray-800/70'
                                    "
                                >
                                    <td
                                        v-for="column in columnsFor(section.key)"
                                        :key="column"
                                        class="max-w-[28rem] whitespace-pre-wrap break-words px-3 py-2 align-top"
                                    >
                                        {{ formatValue(row[column]) }}
                                    </td>
                                </tr>
                                <tr v-if="displayedRows(section.key).length === 0">
                                    <td
                                        :colspan="Math.max(columnsFor(section.key).length, 1)"
                                        class="px-4 py-6 text-center text-gray-500 dark:text-gray-400"
                                    >
                                        Tidak ada baris yang cocok dengan pencarian tabel.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p
                        v-else
                        class="rounded-lg border border-dashed border-gray-300 px-4 py-6 text-center text-sm text-gray-500 dark:border-gray-700 dark:text-gray-400"
                    >
                        Tidak ada data untuk nomor transaksi ini.
                    </p>
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
