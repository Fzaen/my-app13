<script setup>
import { computed, nextTick, ref, watch } from "vue";
import Modal from "@/Components/Modal.vue";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    rows: {
        type: Array,
        required: true,
    },
    startDate: {
        type: String,
        required: true,
    },
    endDate: {
        type: String,
        required: true,
    },
});

const rows = ref(props.rows);
const searchInput = ref("");
const startDateInput = ref(props.startDate);
const endDateInput = ref(props.endDate);
const appliedStartDate = ref(props.startDate);
const appliedEndDate = ref(props.endDate);
const loading = ref(false);
const filterError = ref("");
const copyMessage = ref("");
const copyFallbackOpen = ref(false);
const copyFallbackText = ref("");
const copyFallbackInput = ref(null);
const sortKey = ref("");
const sortDirection = ref("ascending");

watch(
    () => props.rows,
    (value) => {
        rows.value = value;
    },
);
watch(() => props.startDate, (value) => {
    startDateInput.value = value;
    appliedStartDate.value = value;
});
watch(() => props.endDate, (value) => {
    endDateInput.value = value;
    appliedEndDate.value = value;
});

const columns = [
    { key: "tgl", label: "TGL", date: true },
    { key: "pb", label: "ALL PB", numeric: true },
    { key: "sudahsend", label: "SDH_SEND", numeric: true },
    { key: "batal", label: "BATAL", numeric: true },
    { key: "belum_sendhh", label: "BELUM_SEND", numeric: true },
    { key: "sp_ambil", label: "PICKING AMBIL", numeric: true },
    { key: "sp_indopaket", label: "PICKING INDOPAKET", numeric: true },
    { key: "siap_packing", label: "SIAP PACKING", numeric: true },
    { key: "siap_dsp", label: "SIAP DSP", numeric: true },
    { key: "siap_struk_spi", label: "SIAP STRUK SPI", numeric: true },
    { key: "siap_struk_ipp", label: "SIAP STRUK IPP", numeric: true },
    { key: "selesai_struk", label: "SELESAI STRUK", numeric: true },
    { key: "indo_paket", label: "INDO PAKET", numeric: true },
    { key: "ambil_ditoko", label: "AMBIL DI SPI", numeric: true },
];

const cellFilters = {
    tgl: { recid: "all", pin: "all" },
    pb: { recid: "all", pin: "all" },
    sudahsend: { recid: "proses", pin: "all" },
    batal: { recid: "B", pin: "all" },
    belum_sendhh: { recid: "null", pin: "all" },
    sp_ambil: { recid: "1", pin: "ambil" },
    sp_indopaket: { recid: "1", pin: "indopaket" },
    siap_packing: { recid: "2", pin: "all" },
    siap_dsp: { recid: "3", pin: "all" },
    siap_struk_spi: { recid: "5", pin: "ambil" },
    siap_struk_ipp: { recid: "5", pin: "indopaket" },
    selesai_struk: { recid: "6", pin: "all" },
    indo_paket: { recid: "6", pin: "indopaket" },
    ambil_ditoko: { recid: "6", pin: "ambil" },
};

const filteredRows = computed(() => {
    const search = searchInput.value.trim().toLocaleLowerCase("id-ID");

    if (!search) {
        return rows.value;
    }

    const matched = rows.value.filter((row) =>
        columns.some((column) =>
            String(row[column.key] ?? "")
                .toLocaleLowerCase("id-ID")
                .includes(search),
        ),
    );

    if (!sortKey.value) {
        return matched;
    }

    const column = columns.find(({ key }) => key === sortKey.value);
    const direction = sortDirection.value === "ascending" ? 1 : -1;

    return matched
        .map((row, index) => ({ row, index }))
        .sort((left, right) => {
            const comparison = column?.numeric
                ? Number(left.row[sortKey.value]) - Number(right.row[sortKey.value])
                : String(left.row[sortKey.value] ?? "").localeCompare(
                      String(right.row[sortKey.value] ?? ""),
                      "id-ID",
                      { numeric: true, sensitivity: "base" },
                  );

            return comparison === 0
                ? left.index - right.index
                : comparison * direction;
        })
        .map(({ row }) => row);
});

const exportHref = computed(() =>
    route("pb.all.export", {
        start_date: appliedStartDate.value,
        end_date: appliedEndDate.value,
        search: searchInput.value.trim() || undefined,
    }),
);

const loadRows = async () => {
    if (loading.value) {
        return;
    }

    if (startDateInput.value > endDateInput.value) {
        filterError.value = "Tanggal mulai tidak boleh melewati tanggal akhir.";
        return;
    }

    loading.value = true;
    filterError.value = "";

    try {
        const response = await fetch(
            route("pb.all.data", {
                start_date: startDateInput.value,
                end_date: endDateInput.value,
            }),
            {
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            },
        );
        const result = await response.json();

        if (!response.ok) {
            throw new Error(
                result.message || `Data PB gagal dimuat (${response.status}).`,
            );
        }

        if (!result || !Array.isArray(result.rows)) {
            throw new Error("Format data PB tidak valid.");
        }

        rows.value = result.rows;
        appliedStartDate.value = startDateInput.value;
        appliedEndDate.value = endDateInput.value;
    } catch (error) {
        console.error("Failed to load PB summary for the selected date range.", error);
        filterError.value =
            error instanceof Error ? error.message : "Data PB tidak dapat dimuat.";
    } finally {
        loading.value = false;
    }
};

const copyRows = async () => {
    const values = [
        columns.map((column) => column.label),
        ...filteredRows.value.map((row) =>
            columns.map((column) => row[column.key] ?? ""),
        ),
    ];

    const text = values.map((value) => value.join("\t")).join("\n");

    try {
        await copyTextToClipboard(text);
        copyFallbackOpen.value = false;
        copyMessage.value = `${filteredRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        copyFallbackText.value = text;
        copyFallbackOpen.value = true;
        copyMessage.value =
            error instanceof Error
                ? `Browser membatasi salin otomatis (${error.message}). Tekan Ctrl+C pada isi yang sudah dipilih.`
                : "Browser membatasi salin otomatis. Tekan Ctrl+C pada isi yang sudah dipilih.";

        await nextTick();
        selectCopyFallback();
    }
};

const selectCopyFallback = () => {
    copyFallbackInput.value?.focus();
    copyFallbackInput.value?.select();
};

const formatNumber = (value) =>
    new Intl.NumberFormat("id-ID").format(value ?? 0);

const formatDate = (value) =>
    new Intl.DateTimeFormat("id-ID", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(new Date(`${String(value).slice(0, 10)}T00:00:00`));

const changeSort = (column) => {
    if (sortKey.value === column.key) {
        sortDirection.value =
            sortDirection.value === "ascending" ? "descending" : "ascending";
        return;
    }

    sortKey.value = column.key;
    sortDirection.value = "ascending";
};

const sortAria = (column) =>
    sortKey.value === column.key ? sortDirection.value : "none";

const dateInputValue = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, "0");
    const day = String(date.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
};

const reportHref = (row, filters = {}) => {
    const date = String(row.tgl).slice(0, 10);
    const query = new URLSearchParams({
        tglstart: date,
        tglend: date,
        ...filters,
    });

    return `${route("pb.reports.show", { report: "pb-proses" })}?${query.toString()}`;
};

const linkForCell = (row, column) =>
    reportHref(row, cellFilters[column.key]);

const cellClasses = (row, column) => {
    const classes = ["whitespace-nowrap px-4 py-3 text-center font-medium"];
    const date = String(row.tgl).slice(0, 10);
    const today = dateInputValue(new Date());
    const yesterday = new Date();
    yesterday.setDate(yesterday.getDate() - 1);
    const yesterdayValue = dateInputValue(yesterday);

    if (column.key === "belum_sendhh" && Number(row.belum_sendhh) > 0) {
        classes.push("bg-red-950 text-white");
    } else if (
        ["sp_ambil", "sp_indopaket"].includes(column.key) &&
        Number(row.siap_picking) > 0
    ) {
        classes.push("bg-emerald-500 text-gray-950");
    } else if (
        column.key === "siap_packing" &&
        Number(row.siap_packing) > 0
    ) {
        classes.push("bg-emerald-500 text-gray-950");
    } else if (column.key === "siap_dsp" && Number(row.siap_dsp) > 0) {
        classes.push(
            date === today
                ? "bg-emerald-900 text-white"
                : "bg-red-950 text-white",
        );
    } else if (
        ["siap_struk_spi", "siap_struk_ipp"].includes(column.key) &&
        Number(row.siap_struk) > 0
    ) {
        classes.push(
            date === today
                ? "bg-emerald-900 text-white"
                : date === yesterdayValue
                  ? "bg-yellow-400 text-gray-950"
                  : "bg-red-950 text-white",
        );
    } else {
        classes.push("text-gray-700 dark:text-gray-200");
    }

    return classes;
};
</script>

<template>
    <Head title="PB All" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <h1 class="text-xl font-semibold leading-tight text-gray-800">
                    PB All
                </h1>
                <p class="text-sm text-gray-500">
                    {{ formatDate(appliedStartDate) }} – {{ formatDate(appliedEndDate) }}
                </p>
            </div>
        </template>

        <div class="px-4 py-8 sm:px-6 lg:px-8">
            <section
                class="space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:p-6"
            >
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <form
                        class="flex shrink-0 flex-wrap items-end gap-2"
                        @submit.prevent="loadRows"
                    >
                        <label class="grid gap-1 text-sm font-medium text-gray-700 dark:text-gray-200">
                            Dari tanggal
                            <input
                                v-model="startDateInput"
                                type="date"
                                required
                                :disabled="loading"
                                class="min-h-11 w-40 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:opacity-60 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                        </label>
                        <label class="grid gap-1 text-sm font-medium text-gray-700 dark:text-gray-200">
                            Sampai tanggal
                            <input
                                v-model="endDateInput"
                                type="date"
                                required
                                :disabled="loading"
                                class="min-h-11 w-40 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:opacity-60 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                        </label>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="min-h-11 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-60"
                        >
                            {{ loading ? "Memuat..." : "Cari" }}
                        </button>
                    </form>

                    <label class="min-w-[220px] flex-1 lg:mx-auto lg:max-w-xs">
                        <span class="sr-only">Cari dalam hasil PB</span>
                        <input
                            id="pb-summary-search"
                            v-model="searchInput"
                            type="search"
                            placeholder="Cari dalam hasil..."
                            class="min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                        />
                    </label>

                    <div class="flex shrink-0 flex-wrap gap-2">
                        <button
                            type="button"
                            class="min-h-11 rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                            @click="copyRows"
                        >
                            Salin seluruh tabel
                        </button>
                        <a
                            :href="exportHref"
                            class="min-h-11 rounded-lg bg-emerald-600 px-4 py-2 text-center text-sm font-semibold text-white transition hover:bg-emerald-700"
                        >
                            Export Excel
                        </a>
                    </div>
                </div>

                <p
                    v-if="filterError"
                    role="alert"
                    class="text-sm text-red-600 dark:text-red-400"
                >
                    {{ filterError }}
                </p>

                <p
                    v-if="copyMessage"
                    role="status"
                    class="text-sm text-gray-600 dark:text-gray-300"
                >
                    {{ copyMessage }}
                </p>

                <div
                    class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700"
                >
                    <table class="min-w-300 w-full text-sm">
                        <thead
                            class="bg-cyan-100 text-gray-800 dark:bg-slate-800 dark:text-gray-100"
                        >
                            <tr>
                                <th
                                    v-for="column in columns"
                                    :key="column.key"
                                    scope="col"
                                    :aria-sort="sortAria(column)"
                                    class="whitespace-nowrap px-4 py-3 text-center text-xs font-semibold uppercase"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex min-h-8 items-center gap-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
                                        :aria-label="`Urutkan ${column.label}, saat ini ${sortAria(column)}`"
                                        @click="changeSort(column)"
                                    >
                                        {{ column.label }}
                                        <span aria-hidden="true">
                                            {{ sortKey === column.key ? (sortDirection === "ascending" ? "↑" : "↓") : "↕" }}
                                        </span>
                                    </button>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in filteredRows"
                                :key="row.tgl"
                                class="border-t border-gray-100 odd:bg-white even:bg-gray-50 dark:border-gray-700 dark:odd:bg-gray-900 dark:even:bg-gray-800"
                            >
                                <td
                                    v-for="column in columns"
                                    :key="column.key"
                                    :class="cellClasses(row, column)"
                                >
                                    <Link
                                        :href="linkForCell(row, column)"
                                        class="rounded-sm hover:underline focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    >
                                        {{
                                            column.date
                                                ? formatDate(row[column.key])
                                                : formatNumber(row[column.key])
                                        }}
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td
                                    :colspan="columns.length"
                                    class="px-4 py-10 text-center text-sm text-gray-500"
                                >
                                    Tidak ada data PB pada periode ini.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    Menampilkan {{ filteredRows.length }} baris untuk periode
                    {{ formatDate(appliedStartDate) }} sampai {{ formatDate(appliedEndDate) }}.
                </p>
            </section>
        </div>

        <Modal
            :show="copyFallbackOpen"
            max-width="4xl"
            @close="copyFallbackOpen = false"
        >
            <section class="space-y-4 p-5 dark:bg-gray-900">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                    Salin seluruh tabel
                </h2>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    Isi tabel sudah dipilih. Tekan Ctrl+C untuk menyalin, lalu tutup jendela ini.
                </p>
                <textarea
                    ref="copyFallbackInput"
                    v-model="copyFallbackText"
                    readonly
                    rows="12"
                    class="w-full rounded-lg border border-gray-300 bg-gray-50 p-3 font-mono text-xs text-gray-900 selection:bg-indigo-200 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100"
                    @click="selectCopyFallback"
                    @focus="selectCopyFallback"
                />
            </section>
        </Modal>
    </AuthenticatedLayout>
</template>
