<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from "vue";
import { Head, Link, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    mode: {
        type: String,
        required: true,
    },
    title: {
        type: String,
        required: true,
    },
    rows: {
        type: Array,
        default: () => [],
    },
    progressRows: {
        type: Array,
        default: () => [],
    },
    date: {
        type: String,
        default: "",
    },
    stage: {
        type: String,
        default: "01",
    },
    year: {
        type: Number,
        default: new Date().getFullYear(),
    },
    target: {
        type: String,
        default: "",
    },
    storage: {
        type: String,
        default: "",
    },
    report: {
        type: Object,
        default: null,
    },
});

const liveColumns = [
    { key: "div", label: "Div" },
    { key: "plu", label: "PLU" },
    { key: "desk", label: "Deskripsi" },
    { key: "frac", label: "Frac", numeric: true },
    { key: "ket", label: "Flag" },
    { key: "toko", label: "Toko", numeric: true },
    { key: "gudang", label: "Gudang", numeric: true },
    { key: "slp", label: "SLP", numeric: true },
    { key: "spb", label: "SPB", numeric: true },
    { key: "dspb", label: "DSPB", numeric: true },
    { key: "klikreal", label: "Klik", numeric: true },
    { key: "qtyicc", label: "IC", numeric: true },
    { key: "total", label: "Total", numeric: true },
    { key: "lpp", label: "LPP", numeric: true },
    { key: "sel_qty", label: "Selisih Qty", numeric: true },
    { key: "sel_rph", label: "Selisih Rupiah", numeric: true },
    { key: "qty25", label: "Qty SOIC", numeric: true },
    { key: "mtotal", label: "MPP/NBH", numeric: true },
];

const resultColumns = [
    { key: "plu", label: "PLU" },
    { key: "desk", label: "Deskripsi" },
    { key: "frac", label: "Frac", numeric: true },
    { key: "ket", label: "Flag" },
    { key: "so", label: "SO", numeric: true },
    { key: "lpp", label: "LPP", numeric: true },
    { key: "adj", label: "Adj", numeric: true },
    { key: "acost", label: "Acost", numeric: true },
    { key: "sel", label: "Selisih", numeric: true },
    { key: "total", label: "Rupiah", numeric: true },
    { key: "retur", label: "Retur", numeric: true },
    { key: "sosis", label: "SOSIS" },
    { key: "qty1", label: "IC Sebelumnya", numeric: true },
    { key: "ttlsoicsbl", label: "Hasil Akhir", numeric: true },
    { key: "ketso", label: "Keterangan" },
];

const months = [
    "Jan",
    "Feb",
    "Mar",
    "Apr",
    "Mei",
    "Jun",
    "Jul",
    "Agu",
    "Sep",
    "Okt",
    "Nov",
    "Des",
];
const recapColumns = [
    { key: "div", label: "Div" },
    { key: "plu", label: "PLU" },
    { key: "desk", label: "Deskripsi" },
    ...months.flatMap((month, index) => {
        const monthKey = String(index + 1).padStart(2, "0");

        return [
            { key: `${monthKey}_qty`, label: `${month} Qty`, numeric: true },
            { key: `${monthKey}_rph`, label: `${month} Rupiah`, numeric: true },
        ];
    }),
    { key: "ttl_qty", label: "Total Qty", numeric: true },
    { key: "ttl_rph", label: "Total Rupiah", numeric: true },
];
const locationColumns = [{ key: "rak", label: "Rak" }];
const selectedDate = ref(props.date || new Date().toISOString().slice(0, 10));
const selectedYear = ref(props.year);
const selectedStage = ref(props.stage);
const reportTarget = ref(props.target);
const reportStorage = ref(props.storage);
const progressRows = ref(props.progressRows);
const rackDialog = ref(null);
const rackRows = ref([]);
const rackSearch = ref("");
const rackSortDirection = ref("ascending");
const rackLoading = ref(false);
const rackLoaded = ref(false);
const rackError = ref("");
const rackCopyMessage = ref("");
const search = ref("");
const sortKey = ref("");
const sortDirection = ref("ascending");
const copyMessage = ref("");
const progressError = ref("");
const progressLoading = ref(false);
const collator = new Intl.Collator("id-ID", {
    numeric: true,
    sensitivity: "base",
});

const columns = computed(() => {
    if (props.mode === "live") {
        return liveColumns;
    }

    if (props.mode === "results") {
        return resultColumns;
    }

    if (props.mode === "recap") {
        return recapColumns;
    }

    return locationColumns;
});

const filteredRows = computed(() => {
    const term = search.value.trim().toLocaleLowerCase("id-ID");
    const matched = props.rows.filter((row) =>
        term === ""
            ? true
            : columns.value.some((column) =>
                  String(row[column.key] ?? "")
                      .toLocaleLowerCase("id-ID")
                      .includes(term),
              ),
    );
    const column = columns.value.find(({ key }) => key === sortKey.value);
    const direction = sortDirection.value === "ascending" ? 1 : -1;

    return matched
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

const filteredRackRows = computed(() => {
    const term = rackSearch.value.trim().toLocaleLowerCase("id-ID");

    return rackRows.value
        .filter((row) =>
            String(row.rak ?? "")
                .toLocaleLowerCase("id-ID")
                .includes(term),
        )
        .map((row, index) => ({ row, index }))
        .sort((left, right) => {
            const comparison = collator.compare(
                String(left.row.rak ?? ""),
                String(right.row.rak ?? ""),
            );

            return comparison === 0
                ? left.index - right.index
                : comparison * (rackSortDirection.value === "ascending" ? 1 : -1);
        })
        .map(({ row }) => row);
});

watch(
    () => props.date,
    (date) => {
        if (date) {
            selectedDate.value = date;
        }
    },
);
watch(
    () => props.year,
    (year) => {
        selectedYear.value = year;
    },
);
watch(
    () => props.progressRows,
    (rows) => {
        progressRows.value = rows;
    },
);

const syncRackPrintMode = () => {
    document.body.classList.toggle(
        "soic-rack-print",
        props.mode === "location-racks" || rackDialog.value?.open === true,
    );
};

onMounted(syncRackPrintMode);
watch(() => props.mode, syncRackPrintMode);
onUnmounted(() => {
    document.body.classList.remove("soic-rack-print");
});

const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 2,
});

const formatValue = (value, column) => {
    if (value === null || value === undefined || value === "") {
        return "—";
    }

    return column.numeric ? numberFormatter.format(Number(value)) : value;
};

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

const copyRows = async () => {
    const values = [
        columns.value.map((column) => column.label),
        ...filteredRows.value.map((row) =>
            columns.value.map((column) => row[column.key] ?? ""),
        ),
    ];

    try {
        await copyTextToClipboard(values.map((row) => row.join("\t")).join("\n"));
        copyMessage.value = `${filteredRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        console.error("Failed to copy SOIC table.", error);
        copyMessage.value =
            error instanceof Error
                ? `Tabel tidak berhasil disalin: ${error.message}`
                : "Tabel tidak berhasil disalin.";
    }
};

const submitDate = () => {
    const routeName =
        props.mode === "report" ? "so.ic.report" : "so.ic.results";
    const data =
        props.mode === "report"
            ? {
                  date: selectedDate.value,
                  target: reportTarget.value,
                  storage: reportStorage.value,
              }
            : { date: selectedDate.value };

    router.get(route(routeName), data, {
        preserveScroll: true,
        preserveState: true,
        replace: true,
    });
};

const submitYear = () => {
    router.get(
        route("so.ic.recap"),
        { year: selectedYear.value },
        { preserveScroll: true, preserveState: true, replace: true },
    );
};

const refreshProgress = async () => {
    if (progressLoading.value) {
        return;
    }

    progressLoading.value = true;
    progressError.value = "";

    try {
        const response = await fetch(
            route("so.ic.live.progress", { stage: selectedStage.value }),
            {
                credentials: "same-origin",
                headers: {
                    Accept: "application/json",
                    "X-Requested-With": "XMLHttpRequest",
                },
            },
        );

        if (!response.ok) {
            throw new Error(`Progress SOIC gagal dimuat (${response.status}).`);
        }

        const result = await response.json();

        if (!result || !Array.isArray(result.rows)) {
            throw new Error("Format data progress SOIC tidak valid.");
        }

        progressRows.value = result.rows;
    } catch (error) {
        console.error("Failed to refresh SOIC progress.", error);
        progressError.value =
            error instanceof Error
                ? error.message
                : "Progress SOIC tidak dapat dimuat.";
    } finally {
        progressLoading.value = false;
    }
};

const loadRackRows = async () => {
    if (rackLoading.value || rackLoaded.value) {
        return;
    }

    rackLoading.value = true;
    rackError.value = "";

    try {
        const response = await fetch(route("so.ic.live.location-racks.data"), {
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "X-Requested-With": "XMLHttpRequest",
            },
        });

        if (!response.ok) {
            throw new Error(`Daftar lokasi rak gagal dimuat (${response.status}).`);
        }

        const result = await response.json();

        if (!result || !Array.isArray(result.rows)) {
            throw new Error("Format data lokasi rak tidak valid.");
        }

        rackRows.value = result.rows;
        rackLoaded.value = true;
    } catch (error) {
        console.error("Failed to load SOIC rack locations.", error);
        rackError.value =
            error instanceof Error
                ? error.message
                : "Daftar lokasi rak tidak dapat dimuat.";
    } finally {
        rackLoading.value = false;
    }
};

const openRackDialog = () => {
    if (!rackDialog.value?.open) {
        rackDialog.value?.showModal();
    }

    syncRackPrintMode();
    loadRackRows();
};

const closeRackDialog = () => {
    if (rackDialog.value?.open) {
        rackDialog.value.close();
    }

    syncRackPrintMode();
};

const changeRackSort = () => {
    rackSortDirection.value =
        rackSortDirection.value === "ascending" ? "descending" : "ascending";
};

const copyRackRows = async () => {
    const values = [
        ["NO", "RAK"],
        ...filteredRackRows.value.map((row, index) => [index + 1, row.rak ?? ""]),
    ];

    try {
        await copyTextToClipboard(values.map((row) => row.join("\t")).join("\n"));
        rackCopyMessage.value = `${filteredRackRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        console.error("Failed to copy SOIC rack locations.", error);
        rackCopyMessage.value =
            error instanceof Error
                ? `Tabel tidak berhasil disalin: ${error.message}`
                : "Tabel tidak berhasil disalin.";
    }
};

const printPage = () => window.print();
</script>

<template>
    <Head :title="`${title} · SO · IC`" />

    <AuthenticatedLayout>
        <main class="mx-auto max-w-[1900px] space-y-4 px-3 pb-8 pt-4 sm:px-6 lg:px-8">
            <header class="soic-neon-panel rounded-2xl bg-white p-4 dark:bg-gray-900 sm:p-5">
                <nav aria-label="Breadcrumb" class="text-xs font-medium text-gray-500 dark:text-gray-400">
                    <span>SO</span>
                    <span class="px-2">/</span>
                    <span>IC</span>
                </nav>
                <div class="mt-1 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-bold tracking-tight text-gray-900 dark:text-gray-100 sm:text-2xl">
                            {{ title }}
                        </h1>
                        <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                            Stock opname IC · Data mengikuti database yang dipilih.
                        </p>
                    </div>
                    <Link
                        v-if="mode === 'location-racks'"
                        :href="route('so.ic.live')"
                        class="soic-neon-control inline-flex h-9 items-center rounded-lg bg-white px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800"
                    >
                        Kembali ke Live SOIC
                    </Link>
                </div>
            </header>

            <section
                v-if="mode === 'live'"
                class="soic-neon-panel rounded-2xl bg-white p-4 dark:bg-gray-900 sm:p-5"
            >
                <div class="flex flex-wrap items-end gap-2">
                    <label class="grid gap-1 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        Tahap SO
                        <select
                            v-model="selectedStage"
                            class="soic-neon-control h-9 rounded-lg bg-white px-2 text-xs text-gray-900 dark:bg-gray-950 dark:text-white"
                        >
                            <option value="01">Tahap 1</option>
                            <option value="02">Tahap 2</option>
                            <option value="03">Tahap 3</option>
                            <option value="04">Tahap 4</option>
                            <option value="05">Tahap 5</option>
                        </select>
                    </label>
                    <button
                        type="button"
                        :disabled="progressLoading"
                        class="soic-neon-control inline-flex h-9 items-center rounded-lg bg-cyan-700 px-3 text-xs font-bold text-white transition hover:bg-cyan-800 disabled:cursor-wait disabled:opacity-60"
                        @click="refreshProgress"
                    >
                        {{ progressLoading ? "Memuat..." : "Refresh progress" }}
                    </button>
                    <button
                        type="button"
                        class="soic-neon-control inline-flex h-9 items-center rounded-lg bg-white px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="router.reload({ only: ['rows'], preserveScroll: true })"
                    >
                        Refresh data
                    </button>
                    <button
                        type="button"
                        class="soic-neon-control inline-flex h-9 items-center rounded-lg bg-white px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="openRackDialog"
                    >
                        Lokasi Rak · Cetak 80 mm
                    </button>
                </div>
                <p
                    v-if="progressError"
                    class="mt-3 text-xs text-red-700"
                    role="alert"
                >
                    {{ progressError }}
                </p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <article
                        v-for="progress in progressRows"
                        :key="progress.lok"
                        class="soic-neon-control rounded-xl bg-white p-3 dark:bg-gray-950"
                    >
                        <h2 class="text-xs font-bold text-gray-900 dark:text-gray-100">
                            {{ progress.lok }}
                        </h2>
                        <dl class="mt-2 grid grid-cols-3 gap-2 text-xs">
                            <div>
                                <dt class="text-gray-500">Selesai</dt>
                                <dd class="font-semibold text-gray-900 dark:text-gray-100">
                                    {{ formatValue(progress.sudah, { numeric: true }) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Target</dt>
                                <dd class="font-semibold text-gray-900 dark:text-gray-100">
                                    {{ formatValue(progress.total, { numeric: true }) }}
                                </dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">Persen</dt>
                                <dd class="font-semibold text-gray-900 dark:text-gray-100">
                                    {{ formatValue(progress.persen, { numeric: true }) }}%
                                </dd>
                            </div>
                        </dl>
                    </article>
                </div>
            </section>

            <dialog
                v-if="mode === 'live'"
                ref="rackDialog"
                class="soic-rack-dialog fixed left-1/2 top-[8vh] m-0 -translate-x-1/2 border-0 bg-transparent p-0 text-inherit backdrop:bg-gray-950/60"
                aria-labelledby="rack-dialog-title"
                @click.self="closeRackDialog"
                @close="syncRackPrintMode"
            >
                <section class="soic-neon-panel flex max-h-[90vh] w-[min(94vw,760px)] flex-col overflow-hidden rounded-2xl bg-white text-gray-900 dark:bg-gray-900 dark:text-gray-100">
                    <header class="flex items-start justify-between gap-3 border-b border-gray-200 p-4 dark:border-gray-700 sm:p-5">
                        <div>
                            <h2 id="rack-dialog-title" class="text-lg font-bold">
                                Lokasi Rak · Cetak 80 mm
                            </h2>
                            <p class="mt-1 text-xs text-gray-600 dark:text-gray-300">
                                Daftar lokasi dari item SOIC hari ini.
                            </p>
                        </div>
                        <button
                            type="button"
                            class="soic-neon-control inline-flex h-10 shrink-0 items-center rounded-lg bg-white px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800"
                            @click="closeRackDialog"
                        >
                            Tutup
                        </button>
                    </header>

                    <div class="space-y-3 overflow-y-auto p-4 sm:p-5">
                        <div class="flex flex-wrap items-center gap-2">
                            <label class="min-w-40 max-w-md flex-1">
                                <span class="sr-only">Cari lokasi rak</span>
                                <input
                                    v-model="rackSearch"
                                    type="search"
                                    placeholder="Cari lokasi rak..."
                                    class="soic-neon-control h-10 w-full rounded-lg bg-white px-3 text-sm text-gray-900 placeholder:text-gray-400 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500"
                                />
                            </label>
                            <button
                                type="button"
                                class="soic-neon-control h-10 shrink-0 rounded-lg bg-white px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 disabled:cursor-wait disabled:opacity-60 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800"
                                :disabled="rackLoading || !rackLoaded"
                                @click="copyRackRows"
                            >
                                Salin seluruh tabel
                            </button>
                            <p class="text-xs text-gray-600" role="status" aria-live="polite">
                                {{ rackCopyMessage }}
                            </p>
                            <p class="ml-auto text-xs text-gray-500">
                                {{ filteredRackRows.length }} dari {{ rackRows.length }} rak
                            </p>
                        </div>

                        <p v-if="rackError" class="text-sm text-red-700 dark:text-red-400" role="alert">
                            {{ rackError }}
                        </p>
                        <p v-else-if="rackLoading" class="py-5 text-center text-sm text-gray-600 dark:text-gray-300" role="status">
                            Memuat daftar lokasi rak...
                        </p>

                        <div
                            v-else
                            class="soic-80mm-print soic-neon-control mx-auto w-full max-w-[74mm] rounded-xl bg-white p-4 text-gray-900 dark:bg-gray-900 dark:text-gray-100"
                        >
                            <h3 class="mb-3 text-center text-base font-bold">
                                DAFTAR LOKASI RAK
                            </h3>
                            <p class="mb-2 text-center text-xs">
                                LIVE SOIC · {{ new Date().toLocaleDateString("id-ID") }}
                            </p>
                            <div class="overflow-x-auto">
                                <table class="soic-table w-full border-collapse text-sm">
                                    <thead>
                                        <tr>
                                            <th class="w-10 bg-gray-100 px-2 py-1 text-center dark:bg-slate-800">
                                                NO
                                            </th>
                                            <th
                                                scope="col"
                                                :aria-sort="rackSortDirection"
                                                class="bg-gray-100 px-2 py-1 text-center dark:bg-slate-800"
                                            >
                                                <button
                                                    type="button"
                                                    class="inline-flex min-h-8 items-center justify-center gap-1 font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-600"
                                                    :aria-label="`Urutkan RAK, saat ini ${rackSortDirection}`"
                                                    @click="changeRackSort"
                                                >
                                                    RAK
                                                    <span class="soic-screen-only" aria-hidden="true">
                                                        {{ rackSortDirection === "ascending" ? "↑" : "↓" }}
                                                    </span>
                                                </button>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(row, index) in filteredRackRows" :key="row.rak">
                                            <td class="px-2 py-1 text-center">{{ index + 1 }}</td>
                                            <td class="px-2 py-1 text-center font-semibold">{{ row.rak }}</td>
                                        </tr>
                                        <tr v-if="filteredRackRows.length === 0">
                                            <td colspan="2" class="bg-white px-2 py-3 text-center dark:bg-gray-900">
                                                Tidak ada lokasi rak.
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="soic-screen-only soic-neon-control mx-auto flex min-h-11 items-center rounded-lg bg-cyan-700 px-4 text-sm font-bold text-white transition hover:bg-cyan-800 disabled:cursor-wait disabled:opacity-60"
                            :disabled="rackLoading || !rackLoaded || Boolean(rackError)"
                            @click="printPage"
                        >
                            Cetak ke printer 80 mm
                        </button>
                    </div>
                </section>
            </dialog>

            <section
                v-if="mode === 'results' || mode === 'report' || mode === 'recap'"
                class="soic-neon-panel rounded-2xl bg-white p-4 dark:bg-gray-900 sm:p-5"
            >
                <form
                    v-if="mode === 'results' || mode === 'report'"
                    class="flex flex-wrap items-end gap-2"
                    @submit.prevent="submitDate"
                >
                    <label class="grid gap-1 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        Tanggal SO
                        <input
                            v-model="selectedDate"
                            type="date"
                            required
                            class="soic-neon-control h-9 rounded-lg bg-white px-2 text-xs text-gray-900 dark:bg-gray-950 dark:text-white"
                        />
                    </label>
                    <label
                        v-if="mode === 'report'"
                        class="grid gap-1 text-xs font-semibold text-gray-700 dark:text-gray-200"
                    >
                        Target
                        <input
                            v-model="reportTarget"
                            type="text"
                            maxlength="100"
                            class="soic-neon-control h-9 w-36 rounded-lg bg-white px-2 text-xs text-gray-900 dark:bg-gray-950 dark:text-white"
                        />
                    </label>
                    <label
                        v-if="mode === 'report'"
                        class="grid gap-1 text-xs font-semibold text-gray-700 dark:text-gray-200"
                    >
                        Storage
                        <input
                            v-model="reportStorage"
                            type="text"
                            maxlength="100"
                            class="soic-neon-control h-9 w-36 rounded-lg bg-white px-2 text-xs text-gray-900 dark:bg-gray-950 dark:text-white"
                        />
                    </label>
                    <button
                        type="submit"
                        class="soic-neon-control inline-flex h-9 items-center rounded-lg bg-cyan-700 px-3 text-xs font-bold text-white transition hover:bg-cyan-800"
                    >
                        Tampilkan
                    </button>
                    <button
                        v-if="mode === 'report' && report"
                        type="button"
                        class="soic-neon-control inline-flex h-9 items-center rounded-lg bg-white px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="printPage"
                    >
                        Cetak laporan
                    </button>
                </form>
                <form
                    v-else
                    class="flex flex-wrap items-end gap-2"
                    @submit.prevent="submitYear"
                >
                    <label class="grid gap-1 text-xs font-semibold text-gray-700 dark:text-gray-200">
                        Tahun
                        <input
                            v-model.number="selectedYear"
                            type="number"
                            min="2000"
                            max="2100"
                            required
                            class="soic-neon-control h-9 w-28 rounded-lg bg-white px-2 text-xs text-gray-900 dark:bg-gray-950 dark:text-white"
                        />
                    </label>
                    <button
                        type="submit"
                        class="soic-neon-control inline-flex h-9 items-center rounded-lg bg-cyan-700 px-3 text-xs font-bold text-white transition hover:bg-cyan-800"
                    >
                        Tampilkan
                    </button>
                </form>
            </section>

            <section
                v-if="mode === 'report'"
                class="soic-neon-panel soic-print-area rounded-2xl bg-white p-5 dark:bg-gray-900 sm:p-7"
            >
                <template v-if="report?.summary">
                    <p class="text-lg font-bold text-gray-900 dark:text-gray-100">
                        *SPI {{ report.summary.rso_kodeigr }}*/{{ report.summary.tgl }}/{{ target }}/{{ report.summary.kode }}/({{ formatValue(report.summary.total, { numeric: true }) }})/{{ report.summary.selisih }}/{{ storage }}
                    </p>
                    <div class="mt-5 grid gap-6 md:grid-cols-2">
                        <div>
                            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">*PLUS*</h2>
                            <ol class="mt-2 space-y-1">
                                <li
                                    v-for="(row, index) in report.plus"
                                    :key="`plus-${row.rso_prdcd}`"
                                    class="text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ index + 1 }}. {{ row.rso_prdcd }} {{ row.prd_deskripsipanjang }} : +{{ formatValue(row.sel, { numeric: true }) }} PCS
                                </li>
                                <li v-if="report.plus.length === 0" class="text-sm text-gray-500">
                                    Tidak ada selisih plus.
                                </li>
                            </ol>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-gray-900 dark:text-gray-100">*MINUS*</h2>
                            <ol class="mt-2 space-y-1">
                                <li
                                    v-for="(row, index) in report.minus"
                                    :key="`minus-${row.rso_prdcd}`"
                                    class="text-sm text-gray-900 dark:text-gray-100"
                                >
                                    {{ index + 1 }}. {{ row.rso_prdcd }} {{ row.prd_deskripsipanjang }} : {{ formatValue(row.sel, { numeric: true }) }} PCS
                                </li>
                                <li v-if="report.minus.length === 0" class="text-sm text-gray-500">
                                    Tidak ada selisih minus.
                                </li>
                            </ol>
                        </div>
                    </div>
                </template>
                <p v-else-if="report" class="text-center font-semibold text-gray-700 dark:text-gray-200">
                    Tidak ada SO IC pada tanggal ini.
                </p>
                <p v-else class="text-sm text-gray-600">
                    Pilih tanggal SO untuk membuat laporan cetak.
                </p>
            </section>

            <section
                v-if="mode !== 'report'"
                class="soic-neon-panel space-y-3 rounded-2xl bg-white p-4 dark:bg-gray-900 sm:p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex min-w-0 flex-1 items-center gap-2">
                        <label class="min-w-40 max-w-md flex-1">
                            <span class="sr-only">Cari pada tabel {{ title }}</span>
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari di seluruh kolom..."
                                class="soic-neon-control h-9 w-full rounded-lg bg-white px-3 text-xs text-gray-900 placeholder:text-gray-400 dark:bg-gray-950 dark:text-white dark:placeholder:text-gray-500"
                            />
                        </label>
                        <button
                            type="button"
                            class="soic-neon-control h-9 shrink-0 rounded-lg bg-white px-3 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 dark:bg-gray-950 dark:text-gray-200 dark:hover:bg-gray-800"
                            @click="copyRows"
                        >
                            Salin seluruh tabel
                        </button>
                    </div>
                    <p class="text-xs text-gray-600" role="status" aria-live="polite">
                        {{ copyMessage }}
                    </p>
                    <p class="text-xs text-gray-500">
                        {{ filteredRows.length }} dari {{ rows.length }} baris
                        <span v-if="date">· {{ date }}</span>
                        <span v-if="mode === 'recap'">· {{ year }}</span>
                    </p>
                </div>

                <div
                    v-if="mode === 'location-racks'"
                    class="soic-80mm-print soic-neon-control mx-auto w-full max-w-[74mm] rounded-xl bg-white p-4 text-gray-900 dark:bg-gray-900 dark:text-gray-100"
                >
                    <h2 class="mb-3 text-center text-base font-bold">
                        DAFTAR LOKASI RAK
                    </h2>
                    <p class="mb-2 text-center text-xs">
                        LIVE SOIC · {{ new Date().toLocaleDateString("id-ID") }}
                    </p>
                    <table class="soic-table w-full border-collapse text-sm">
                        <thead>
                            <tr>
                                <th class="w-10 bg-gray-100 px-2 py-1 text-center dark:bg-slate-800">NO</th>
                                <th class="bg-gray-100 px-2 py-1 text-center dark:bg-slate-800">RAK</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, index) in filteredRows" :key="`${row.rak}-${index}`">
                                <td class="px-2 py-1 text-center">{{ index + 1 }}</td>
                                <td class="px-2 py-1 text-center font-semibold">{{ row.rak }}</td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td colspan="2" class="bg-white px-2 py-3 text-center dark:bg-gray-900">
                                    Tidak ada lokasi rak.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-else class="soic-neon-control overflow-auto rounded-xl bg-white dark:bg-gray-900">
                    <table class="soic-table w-full min-w-max border-collapse text-left text-xs text-gray-900 dark:text-gray-100">
                        <thead class="sticky top-0 z-10">
                            <tr>
                                <th
                                    v-for="column in columns"
                                    :key="column.key"
                                    scope="col"
                                    :aria-sort="sortAria(column)"
                                    class="whitespace-nowrap bg-gray-100 px-2 py-2 font-semibold dark:bg-slate-800"
                                >
                                    <button
                                        type="button"
                                        class="flex items-center gap-1 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-600"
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
                                v-for="(row, index) in filteredRows"
                                :key="`${row.plu ?? row.rak ?? index}-${index}`"
                                class="odd:bg-white even:bg-gray-50 dark:odd:bg-gray-900 dark:even:bg-gray-800"
                            >
                                <td
                                    v-for="column in columns"
                                    :key="column.key"
                                    class="whitespace-nowrap bg-white px-2 py-1.5 dark:bg-gray-900"
                                >
                                    {{ formatValue(row[column.key], column) }}
                                </td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td :colspan="columns.length" class="bg-white px-4 py-8 text-center text-gray-500 dark:bg-gray-900 dark:text-gray-400">
                                    Tidak ada data {{ title }}.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div
                    v-if="mode === 'live'"
                    class="soic-neon-control rounded-lg bg-white p-2 text-xs text-gray-600 dark:bg-gray-950 dark:text-gray-300"
                >
                    Ringkasan progress di atas menampilkan lokasi DISPLAY dan GUDANG untuk tahap yang dipilih.
                </div>

                <button
                    v-if="mode === 'location-racks'"
                    type="button"
                    class="soic-screen-only soic-neon-control mx-auto flex h-10 items-center rounded-lg bg-cyan-700 px-4 text-sm font-bold text-white transition hover:bg-cyan-800"
                    @click="printPage"
                >
                    Cetak ke printer 80 mm
                </button>
            </section>
        </main>
    </AuthenticatedLayout>
</template>
