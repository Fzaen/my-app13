<script setup>
import { computed, ref, watch } from "vue";
import { Head, router, useForm, usePoll } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PerformanceChart from "@/Components/PerformanceChart.vue";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    report: { type: String, required: true },
    reportTitle: { type: String, required: true },
    isLive: { type: Boolean, required: true },
    filters: { type: Object, required: true },
    cutoff: { type: String, default: null },
    rows: { type: Array, required: true },
    progressRows: { type: Array, required: true },
    summary: { type: Object, required: true },
});

const form = useForm({ cutoff: props.cutoff ?? "" });
const search = ref("");
const sort = ref({ column: "", direction: "asc" });
const page = ref(1);
const pageSize = ref(50);
const copyMessage = ref("");
const isRefreshing = ref(false);
const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 2,
});
const currencyFormatter = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
});
const chartColors = ["#a3e635", "#facc15", "#34d399", "#fbbf24", "#84cc16"];
const isPluRecap = computed(() => props.report === "rekap-lhso-plu");
const columns = computed(() => Object.keys(props.rows[0] ?? {}));
const stageProgressRows = computed(() => {
    const plannedQuantity = Number(props.summary.planogramQty ?? 0);
    const stages = [
        ["Draft awal", "awal"],
        ["Tahap 01", "lhso01"],
        ["Tahap 02", "lhso02"],
        ["Tahap 03", "lhso03"],
        ["Tahap 04", "lhso04"],
    ];

    return stages.map(([location, key]) => {
        const quantity = props.rows.reduce(
            (total, row) => total + Number(row[key] ?? 0),
            0,
        );

        return {
            location,
            total: plannedQuantity,
            completed: quantity,
            percentage:
                plannedQuantity > 0 ? (quantity / plannedQuantity) * 100 : 0,
        };
    });
});
const chartRows = computed(() =>
    isPluRecap.value ? stageProgressRows.value : props.progressRows,
);
const chartMax = computed(() => {
    const maximum = Math.max(
        100,
        ...chartRows.value.map((row) => Number(row.percentage ?? 0)),
    );

    return Math.ceil(maximum / 10) * 10;
});
const chartData = computed(() => ({
    labels: chartRows.value.map((row) => row.location),
    datasets: [
        {
            label: isPluRecap.value ? "Jumlah tahap terhadap plano" : "Progress",
            data: chartRows.value.map((row) => Number(row.percentage ?? 0)),
            backgroundColor: chartRows.value.map(
                (_row, index) => chartColors[index % chartColors.length],
            ),
            borderColor: chartRows.value.map(
                (_row, index) => chartColors[index % chartColors.length],
            ),
            borderWidth: 1,
            borderRadius: 5,
            borderSkipped: false,
            maxBarThickness: 72,
        },
    ],
}));
const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: { intersect: false, mode: "index" },
    scales: {
        x: {
            grid: { display: false },
            ticks: { color: "#d1d5db" },
        },
        y: {
            beginAtZero: true,
            max: chartMax.value,
            grid: { color: "#374151" },
            ticks: {
                color: "#d1d5db",
                callback: (value) => `${numberFormatter.format(value)}%`,
            },
        },
    },
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (item) =>
                    `Progress: ${formatPercent(item.raw)}${
                        isPluRecap.value
                            ? ` (${formatNumber(chartRows.value[item.dataIndex]?.completed)} item)`
                            : ""
                    }`,
            },
        },
    },
}));
const manualProgressCharts = computed(() =>
    props.progressRows.map((row) => {
        const completed = Number(row.completed ?? 0);
        const remaining = Math.max(Number(row.total ?? 0) - completed, 0);

        return {
            ...row,
            data: {
                labels: ["Sudah di-SO", "Belum di-SO"],
                datasets: [
                    {
                        data: [completed, remaining],
                        backgroundColor: ["#a3e635", "#334155"],
                        borderColor: "#020617",
                        borderWidth: 2,
                    },
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: "70%",
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: (item) =>
                                `${item.label}: ${formatNumber(item.raw)} lokasi`,
                        },
                    },
                },
            },
        };
    }),
);
const summaryCards = computed(() => {
    if (isPluRecap.value) {
        return [
            {
                label: "Jumlah PLU",
                value: Number(props.summary.pluCount ?? 0),
                type: "number",
            },
            {
                label: "Qty plano",
                value: Number(props.summary.planogramQty ?? 0),
                type: "number",
            },
            {
                label: "Selisih qty",
                value: Number(props.summary.qtyDifference ?? 0),
                type: "number",
            },
            {
                label: "Selisih RPH",
                value: Number(props.summary.valueDifference ?? 0),
                type: "currency",
            },
        ];
    }

    return [
        {
            label: "Total lokasi",
            value: Number(props.summary.total ?? 0),
            type: "number",
        },
        {
            label: "Sudah di-SO",
            value: Number(props.summary.completed ?? 0),
            type: "number",
        },
        {
            label: "Belum di-SO",
            value: Number(props.summary.remaining ?? 0),
            type: "number",
        },
        {
            label: "Progress",
            value: Number(props.summary.percentage ?? 0),
            type: "percentage",
        },
    ];
});
const filteredRows = computed(() => {
    const term = search.value.trim().toLocaleLowerCase("id-ID");
    const matching = props.rows.filter((row) =>
        !term
            ? true
            : columns.value.some((column) =>
                  String(cellValue(row[column], column))
                      .toLocaleLowerCase("id-ID")
                      .includes(term),
              ),
    );
    const direction = sort.value.direction === "asc" ? 1 : -1;

    return [...matching].sort((first, second) => {
        if (!sort.value.column) {
            return 0;
        }

        const firstValue = first[sort.value.column];
        const secondValue = second[sort.value.column];

        if (
            firstValue !== null &&
            secondValue !== null &&
            Number.isFinite(Number(firstValue)) &&
            Number.isFinite(Number(secondValue)) &&
            sort.value.column !== "plu"
        ) {
            return (Number(firstValue) - Number(secondValue)) * direction;
        }

        return (
            String(firstValue ?? "").localeCompare(
                String(secondValue ?? ""),
                "id-ID",
                { numeric: true, sensitivity: "base" },
            ) * direction
        );
    });
});
const totalPages = computed(() =>
    Math.max(1, Math.ceil(filteredRows.value.length / pageSize.value)),
);
const visibleRows = computed(() => {
    const start = (page.value - 1) * pageSize.value;

    return filteredRows.value.slice(start, start + pageSize.value);
});

watch([search, pageSize], () => {
    page.value = 1;
    copyMessage.value = "";
});
watch(totalPages, (pages) => {
    if (page.value > pages) {
        page.value = pages;
    }
});
watch(
    () => props.cutoff,
    (cutoff) => {
        if (cutoff) {
            form.cutoff = cutoff;
        }
    },
);

usePoll(
    60000,
    {
        only: ["rows", "progressRows", "summary"],
        onStart: () => {
            isRefreshing.value = true;
        },
        onFinish: () => {
            isRefreshing.value = false;
        },
    },
    { autoStart: props.isLive },
);

function formatNumber(value) {
    return numberFormatter.format(Number(value ?? 0));
}

function formatPercent(value) {
    return `${numberFormatter.format(Number(value ?? 0))}%`;
}

function formatSummary(value, type) {
    if (type === "currency") {
        return currencyFormatter.format(Number(value ?? 0));
    }

    if (type === "percentage") {
        return formatPercent(value);
    }

    return formatNumber(value);
}

function columnLabel(column) {
    const labels = {
        location: "LOKASI",
        location_type: "TIPE",
        plu: "PLU",
        desk: "DESKRIPSI",
        frac: "FRAC",
        lpp: "LPP",
        plano: "PLANO",
        sel_total: "SEL TOTAL",
        setlimit: "SET LIMIT",
        max_flag: "TAHAP AKTIF",
        qty01: "TAHAP 01",
        qty02: "TAHAP 02",
        qty03: "TAHAP 03",
        qty04: "TAHAP 04",
        sel01: "SEL 01",
        sel02: "SEL 02",
        sel03: "SEL 03",
        sel04: "SEL 04",
        lso_qty: "QTY SO",
        selreal: "SELISIH SO",
        progress: "PETUGAS",
        acost: "ACOST",
        sel: "SEL",
        selrph: "SEL RPH",
        lks_qty: "QTY SO",
        jamso: "JAM SO",
        so_user: "USER SO",
        so_status: "STATUS SO",
        awal: "AWAL",
        lhso01: "TAHAP 01",
        lhso02: "TAHAP 02",
        lhso03: "TAHAP 03",
        lhso04: "TAHAP 04",
        qtyso: "QTY PLANO",
        qtysel: "SELISIH QTY",
        rphplano: "RPH PLANO",
        rphlpp: "RPH LPP",
        rphsel: "SELISIH RPH",
    };

    return labels[column] ?? column.replaceAll("_", " ").toLocaleUpperCase("id-ID");
}

function cellValue(value, column) {
    if (value === null || value === undefined || value === "") {
        return "-";
    }

    if (column === "jamso") {
        return new Intl.DateTimeFormat("id-ID", {
            dateStyle: "short",
            timeStyle: "short",
        }).format(new Date(value));
    }

    if (/^(acost|selrph|rphplano|rphlpp|rphsel)$/i.test(column)) {
        return currencyFormatter.format(Number(value));
    }

    if (
        /^(frac|lpp|plano|sel_total|qty\d+|sel\d+|lso_qty|selreal|lks_qty|sel|awal|lhso\d+|qtyso|qtysel)$/i.test(
            column,
        )
    ) {
        return formatNumber(value);
    }

    return String(value);
}

function cellClass(value, column) {
    if (
        !["sel_total", "sel01", "sel02", "sel03", "sel04", "selreal", "sel", "selrph", "qtysel", "rphsel"].includes(
            column,
        )
    ) {
        return "";
    }

    const numericValue = Number(value);

    return numericValue < 0
        ? "font-semibold text-rose-400"
        : numericValue > 0
          ? "font-semibold text-lime-300"
          : "";
}

function sortDirection(column) {
    if (sort.value.column !== column) {
        return "none";
    }

    return sort.value.direction === "asc" ? "ascending" : "descending";
}

function toggleSort(column) {
    if (sort.value.column === column) {
        sort.value.direction = sort.value.direction === "asc" ? "desc" : "asc";

        return;
    }

    sort.value = { column, direction: "asc" };
}

function submitCutoff() {
    form.get(route("so.sonas.report", { report: props.report }), {
        preserveScroll: true,
        preserveState: true,
    });
}

function refreshNow() {
    router.reload({
        only: ["rows", "progressRows", "summary"],
        onStart: () => {
            isRefreshing.value = true;
        },
        onFinish: () => {
            isRefreshing.value = false;
        },
    });
}

function openLocationPrint() {
    const popup = window.open(
        route("so.sonas.location-print"),
        "sonas-location-print",
        "popup,width=420,height=720,scrollbars=yes",
    );

    if (!popup) {
        copyMessage.value = "Izinkan popup untuk membuka cetak lokasi rak.";
    }
}

async function copyTable() {
    const lines = [
        columns.value.map(columnLabel).join("\t"),
        ...filteredRows.value.map((row) =>
            columns.value
                .map((column) => String(cellValue(row[column], column)))
                .join("\t"),
        ),
    ];

    try {
        await copyTextToClipboard(lines.join("\n"));
        copyMessage.value = `${filteredRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        if (!(error instanceof Error)) {
            throw error;
        }

        copyMessage.value = "Tabel gagal disalin. Silakan coba kembali.";
    }
}
</script>

<template>
    <Head :title="`${reportTitle} · SO · SONAS`" />

    <AuthenticatedLayout>
        <main class="mx-auto max-w-[1900px] space-y-4 px-3 pb-8 pt-4 sm:px-6 lg:px-8">
            <header
                class="space-y-3 rounded-2xl border border-yellow-300/80 bg-slate-950 p-4 shadow-[0_0_18px_rgba(250,204,21,0.16)] sm:p-5"
            >
                <nav aria-label="Breadcrumb" class="text-xs font-medium text-gray-400">
                    <span>SO</span>
                    <span aria-hidden="true" class="px-1">/</span>
                    <span>SONAS</span>
                    <span aria-hidden="true" class="px-1">/</span>
                    <span class="text-lime-300">{{ reportTitle }}</span>
                </nav>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl font-bold text-white sm:text-2xl">
                            {{ reportTitle }}
                        </h1>
                        <p class="mt-1 text-sm text-gray-300">
                            Ringkasan dan detail proses stok opname SONAS.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            v-if="isLive"
                            class="text-xs text-lime-300"
                            role="status"
                            aria-live="polite"
                        >
                            {{ isRefreshing ? "Memperbarui..." : "Pembaruan otomatis tiap 60 detik" }}
                        </span>
                        <button
                            type="button"
                            class="min-h-11 rounded-lg border border-yellow-300 px-4 text-sm font-semibold text-yellow-200 transition hover:bg-yellow-300/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-yellow-300"
                            @click="openLocationPrint"
                        >
                            Cetak lokasi rak · 80 mm
                        </button>
                        <button
                            v-if="isLive"
                            type="button"
                            class="min-h-11 rounded-lg border border-lime-400 px-4 text-sm font-semibold text-lime-200 transition hover:bg-lime-400/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-400"
                            :disabled="isRefreshing"
                            @click="refreshNow"
                        >
                            Muat ulang
                        </button>
                    </div>
                </div>
            </header>

            <section
                v-if="report !== 'live-manual-so'"
                class="mx-auto grid w-full max-w-6xl gap-3 rounded-2xl border border-lime-400/80 bg-slate-950 p-3 shadow-[0_0_16px_rgba(132,204,22,0.14)] lg:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)] sm:p-4"
                aria-label="Ringkasan laporan SONAS"
            >
                <div class="grid grid-cols-2 gap-2">
                    <article
                        v-for="(card, index) in summaryCards"
                        :key="card.label"
                        class="rounded-lg border bg-slate-900 px-3 py-2"
                        :class="
                            index % 2 === 0
                                ? 'border-yellow-300/70'
                                : 'border-lime-400/70'
                        "
                    >
                        <p class="text-[11px] text-gray-400">{{ card.label }}</p>
                        <p class="mt-1 text-lg font-bold leading-tight text-white">
                            {{ formatSummary(card.value, card.type) }}
                        </p>
                    </article>
                </div>

                <div class="rounded-xl border border-yellow-300/60 bg-slate-900/70 p-3">
                    <h2 class="font-semibold text-white">
                        {{ isPluRecap ? "Rekap jumlah setiap tahap terhadap plano" : "Progress berdasarkan tipe lokasi" }}
                    </h2>
                    <div v-if="chartRows.length" class="mt-2 h-36 sm:h-40">
                        <PerformanceChart
                            type="bar"
                            :data="chartData"
                            :options="chartOptions"
                            :aria-label="`Grafik ${reportTitle}`"
                        />
                    </div>
                    <p v-else class="py-6 text-center text-xs text-gray-400">
                        Belum ada data untuk ditampilkan pada grafik.
                    </p>
                </div>
            </section>

            <section
                v-if="report === 'live-manual-so'"
                class="mx-auto grid w-full max-w-6xl gap-3 rounded-2xl border border-lime-400/80 bg-slate-950 p-3 shadow-[0_0_16px_rgba(132,204,22,0.14)] lg:grid-cols-[minmax(0,1.2fr)_minmax(18rem,0.8fr)] sm:p-4"
                aria-label="Ringkasan dan filter Manual SO"
            >
                <div class="space-y-3">
                    <form
                        class="flex flex-wrap items-end gap-2"
                        @submit.prevent="submitCutoff"
                    >
                        <label class="flex min-w-52 flex-1 flex-col gap-1 text-xs font-medium text-gray-200">
                            Waktu acuan SUDAH/BELUM
                            <input
                                v-model="form.cutoff"
                                type="datetime-local"
                                required
                                class="min-h-10 rounded-lg border-gray-600 bg-slate-900 text-sm text-white shadow-sm focus:border-lime-400 focus:ring-lime-400"
                            />
                        </label>
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="min-h-10 rounded-lg bg-lime-500 px-4 text-sm font-bold text-slate-950 transition hover:bg-lime-400 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-300 disabled:opacity-60"
                        >
                            {{ form.processing ? "Memuat..." : "Terapkan" }}
                        </button>
                        <span
                            v-if="form.errors.cutoff"
                            class="w-full text-xs text-rose-300"
                            role="alert"
                        >
                            {{ form.errors.cutoff }}
                        </span>
                        <p class="w-full text-[11px] text-gray-400">
                            Status SUDAH jika waktu perubahan melewati acuan.
                        </p>
                    </form>

                    <div class="grid grid-cols-2 gap-2 xl:grid-cols-4">
                        <article
                            v-for="(card, index) in summaryCards"
                            :key="card.label"
                            class="rounded-lg border bg-slate-900 px-3 py-2"
                            :class="
                                index % 2 === 0
                                    ? 'border-yellow-300/70'
                                    : 'border-lime-400/70'
                            "
                        >
                            <p class="text-[11px] text-gray-400">{{ card.label }}</p>
                            <p class="mt-1 text-lg font-bold leading-tight text-white">
                                {{ formatSummary(card.value, card.type) }}
                            </p>
                        </article>
                    </div>
                </div>

                <div class="rounded-xl border border-yellow-300/60 bg-slate-900/70 p-3">
                    <h2 class="text-sm font-semibold text-white">
                        Progress lokasi
                    </h2>
                    <p class="mt-1 flex flex-wrap gap-x-3 text-[11px] text-gray-400">
                        <span class="inline-flex items-center gap-1">
                            <span class="h-2 w-2 rounded-full bg-lime-400"></span>
                            Sudah di-SO
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <span class="h-2 w-2 rounded-full bg-slate-600"></span>
                            Belum di-SO
                        </span>
                    </p>
                    <div
                        v-if="manualProgressCharts.length"
                        class="mt-2 grid gap-2 sm:grid-cols-2"
                    >
                        <article
                            v-for="progress in manualProgressCharts"
                            :key="progress.location"
                            class="flex min-w-0 items-center gap-2 rounded-lg border border-slate-700 p-2"
                        >
                            <div class="h-20 w-20 shrink-0">
                                <PerformanceChart
                                    type="doughnut"
                                    :data="progress.data"
                                    :options="progress.options"
                                    :aria-label="`Progress ${progress.location}: ${formatPercent(progress.percentage)}`"
                                />
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-xs font-semibold text-lime-200">
                                    {{ progress.location }}
                                </h3>
                                <p class="mt-1 text-sm font-bold text-white">
                                    {{ formatPercent(progress.percentage) }}
                                </p>
                                <p class="text-[11px] text-gray-400">
                                    {{ formatNumber(progress.completed) }} / {{ formatNumber(progress.total) }} lokasi
                                </p>
                            </div>
                        </article>
                    </div>
                    <p v-else class="py-5 text-center text-xs text-gray-400">
                        Belum ada progress lokasi.
                    </p>
                </div>
            </section>

            <section
                class="space-y-3 rounded-2xl border border-yellow-300/80 bg-slate-950 p-3 shadow-[0_0_16px_rgba(250,204,21,0.12)] sm:p-4"
            >
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="font-semibold text-white">Detail {{ reportTitle }}</h2>
                        <p class="mt-1 text-xs text-gray-400" role="status" aria-live="polite">
                            {{ copyMessage || `${filteredRows.length.toLocaleString("id-ID")} baris ditemukan.` }}
                        </p>
                    </div>
                </div>

                <div class="flex min-w-0 flex-col gap-2 sm:flex-row sm:items-center">
                    <label class="sr-only" for="sonas-search">Cari detail SONAS</label>
                    <input
                        id="sonas-search"
                        v-model="search"
                        type="search"
                        placeholder="Cari di seluruh kolom..."
                        class="min-h-11 min-w-0 flex-1 rounded-lg border-gray-600 bg-slate-900 text-sm text-white placeholder:text-gray-400 focus:border-lime-400 focus:ring-lime-400"
                    />
                    <button
                        type="button"
                        :disabled="filteredRows.length === 0"
                        class="min-h-11 shrink-0 rounded-lg border border-yellow-300 px-4 text-sm font-semibold text-yellow-200 transition hover:bg-yellow-300/10 focus:outline-none focus-visible:ring-2 focus-visible:ring-yellow-300 disabled:cursor-not-allowed disabled:opacity-50"
                        @click="copyTable"
                    >
                        Salin seluruh tabel
                    </button>
                </div>

                <div
                    class="max-h-[70dvh] min-h-0 overflow-auto overscroll-contain rounded-lg border border-lime-400/50 touch-pan-x touch-pan-y"
                >
                    <table
                        v-if="columns.length && visibleRows.length"
                        class="w-max min-w-full border-collapse text-left text-xs text-gray-200 sm:text-sm"
                    >
                        <thead class="sticky top-0 z-10 bg-slate-800 text-lime-200">
                            <tr>
                                <th
                                    v-for="column in columns"
                                    :key="column"
                                    scope="col"
                                    :aria-sort="sortDirection(column)"
                                    class="max-w-64 border-b border-lime-400/40 px-3 py-2 font-semibold"
                                >
                                    <button
                                        type="button"
                                        class="min-h-9 whitespace-nowrap text-left hover:text-yellow-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-lime-400"
                                        @click="toggleSort(column)"
                                    >
                                        {{ columnLabel(column) }}
                                        <span aria-hidden="true">
                                            {{
                                                sort.column === column
                                                    ? sort.direction === "asc"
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
                                v-for="(row, rowIndex) in visibleRows"
                                :key="row.location ?? row.plu ?? rowIndex"
                                class="border-b border-slate-700/80 last:border-b-0 hover:bg-lime-400/5"
                            >
                                <td
                                    v-for="column in columns"
                                    :key="column"
                                    class="max-w-72 whitespace-nowrap px-3 py-2 align-top"
                                    :class="cellClass(row[column], column)"
                                >
                                    {{ cellValue(row[column], column) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-else class="p-8 text-center text-sm text-gray-400">
                        {{ rows.length ? "Tidak ada data yang cocok dengan pencarian." : "Belum ada data." }}
                    </p>
                </div>

                <div
                    v-if="filteredRows.length"
                    class="flex flex-wrap items-center justify-between gap-3 text-sm text-gray-300"
                >
                    <label class="flex min-h-10 items-center gap-2">
                        Baris per halaman
                        <select
                            v-model.number="pageSize"
                            class="min-h-10 rounded-lg border-gray-600 bg-slate-900 py-1 text-sm text-white"
                        >
                            <option :value="25">25</option>
                            <option :value="50">50</option>
                            <option :value="100">100</option>
                        </select>
                    </label>
                    <div class="flex items-center gap-2">
                        <span>Halaman {{ page }} dari {{ totalPages }}</span>
                        <button
                            type="button"
                            :disabled="page <= 1"
                            class="min-h-10 rounded-lg border border-lime-400/60 px-3 font-semibold disabled:cursor-not-allowed disabled:opacity-40"
                            @click="page -= 1"
                        >
                            Sebelumnya
                        </button>
                        <button
                            type="button"
                            :disabled="page >= totalPages"
                            class="min-h-10 rounded-lg border border-lime-400/60 px-3 font-semibold disabled:cursor-not-allowed disabled:opacity-40"
                            @click="page += 1"
                        >
                            Selanjutnya
                        </button>
                    </div>
                </div>
            </section>

        </main>
    </AuthenticatedLayout>
</template>
