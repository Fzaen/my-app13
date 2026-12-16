<script setup>
import { computed, ref, watch } from "vue";
import { Head, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import LineChart from "@/Components/LineChart.vue";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    reportTitle: {
        type: String,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
    operators: {
        type: Array,
        required: true,
    },
    operator: {
        type: Object,
        default: null,
    },
    dailyRows: {
        type: Array,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    report: props.filters.report,
    operator: props.filters.operator ?? "",
    tglstart: props.filters.tglstart,
    tglend: props.filters.tglend,
});
const search = ref("");
const sort = ref({ column: "date", direction: "asc" });
const copyMessage = ref("");
const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 0,
});
const compactFormatter = new Intl.NumberFormat("id-ID", {
    notation: "compact",
    maximumFractionDigits: 1,
});
const currencyFormatter = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
});
const trendColumns = computed(() => [
    { key: "date", label: "Tanggal", type: "date" },
    { key: "pbCount", label: "PB", type: "number" },
    { key: "items", label: "Item", type: "number" },
    { key: "amount", label: "RPH", type: "currency" },
    { key: "contribution", label: "Kontribusi", type: "percentage" },
]);
const metrics = computed(() => [
    {
        key: "pbCount",
        label: "Total PB",
        type: "number",
        value: Number(props.summary.pbCount ?? 0),
        color: "#38bdf8",
    },
    {
        key: "items",
        label: "Total item",
        type: "number",
        value: Number(props.summary.items ?? 0),
        color: "#34d399",
    },
    {
        key: "amount",
        label: "Total RPH",
        type: "currency",
        value: Number(props.summary.amount ?? 0),
        color: "#fbbf24",
    },
    {
        key: "contribution",
        label: "Kontribusi periode",
        type: "percentage",
        value: Number(props.summary.contribution ?? 0),
        color: "#a78bfa",
    },
]);
const trendMetrics = computed(() =>
    metrics.value.map((metric) => {
        const firstValue = Number(props.dailyRows[0]?.[metric.key] ?? 0);
        const lastValue = Number(
            props.dailyRows[props.dailyRows.length - 1]?.[metric.key] ?? 0,
        );
        const difference = lastValue - firstValue;

        return {
            ...metric,
            firstValue,
            lastValue,
            difference,
            direction:
                difference > 0 ? "up" : difference < 0 ? "down" : "stable",
        };
    }),
);
const filteredRows = computed(() => {
    const query = search.value.trim().toLocaleLowerCase("id-ID");
    const rows = props.dailyRows.filter((row) => {
        if (!query) {
            return true;
        }

        return trendColumns.value
            .map((column) => formatValue(row[column.key], column.type))
            .some((value) => value.toLocaleLowerCase("id-ID").includes(query));
    });
    const direction = sort.value.direction === "asc" ? 1 : -1;

    return [...rows].sort((first, second) => {
        const firstValue = first[sort.value.column];
        const secondValue = second[sort.value.column];

        if (typeof firstValue === "number" && typeof secondValue === "number") {
            return (firstValue - secondValue) * direction;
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
const contributionBasis = computed(() =>
    props.filters.report === "picking"
        ? "Kontribusi dihitung dari RPH petugas dibanding total RPH semua petugas per hari."
        : "Kontribusi dihitung dari jumlah item petugas dibanding total item semua petugas per hari.",
);

watch(
    () => [
        props.filters.report,
        props.filters.operator,
        props.filters.tglstart,
        props.filters.tglend,
    ],
    ([report, operator, tglstart, tglend]) => {
        form.defaults({ report, operator: operator ?? "", tglstart, tglend });
        form.reset();
    },
);

function formatNumber(value) {
    return numberFormatter.format(Number(value ?? 0));
}

function formatCurrency(value) {
    return currencyFormatter.format(Number(value ?? 0));
}

function formatPercent(value) {
    return `${Number(value ?? 0).toLocaleString("id-ID", {
        minimumFractionDigits: 1,
        maximumFractionDigits: 1,
    })}%`;
}

function formatDate(value) {
    const [year, month, day] = String(value).slice(0, 10).split("-").map(Number);

    if (!year || !month || !day) {
        return String(value ?? "");
    }

    return new Intl.DateTimeFormat("id-ID", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(new Date(year, month - 1, day));
}

function formatValue(value, type) {
    if (type === "date") {
        return formatDate(value);
    }

    if (type === "currency") {
        return formatCurrency(value);
    }

    if (type === "percentage") {
        return formatPercent(value);
    }

    return formatNumber(value);
}

function formatTrend(metric) {
    if (props.dailyRows.length === 0) {
        return "Tidak ada hari aktif untuk dibandingkan";
    }

    if (props.dailyRows.length === 1) {
        return "Hanya 1 hari aktif; tren belum dapat dibandingkan";
    }

    if (metric.direction === "stable") {
        return "Stabil dibanding hari aktif pertama";
    }

    const movement = metric.direction === "up" ? "Naik" : "Turun";
    const value = Math.abs(metric.difference);
    const formattedValue =
        metric.type === "currency"
            ? formatCurrency(value)
            : metric.type === "percentage"
              ? `${value.toLocaleString("id-ID", {
                    minimumFractionDigits: 1,
                    maximumFractionDigits: 1,
                })} poin persentase`
              : formatNumber(value);
    const unit =
        metric.type !== "number"
            ? ""
            : metric.key === "pbCount"
              ? " PB"
              : " item";

    return `${movement} ${formattedValue}${unit} dari hari aktif pertama`;
}

function chartData(metric) {
    return {
        labels: props.dailyRows.map((row) => row.date),
        datasets: [
            {
                label: metric.label,
                data: props.dailyRows.map((row) => Number(row[metric.key] ?? 0)),
                borderColor: metric.color,
                backgroundColor: `${metric.color}30`,
                pointBackgroundColor: metric.color,
                pointBorderColor: "#111827",
                pointRadius: 4,
                pointHoverRadius: 6,
                borderWidth: 3,
                tension: 0.3,
                fill: true,
                valueLabelFormatter: (value) =>
                    metric.type === "currency"
                        ? compactFormatter.format(value)
                        : metric.type === "percentage"
                          ? `${value.toLocaleString("id-ID", {
                                maximumFractionDigits: 1,
                            })}%`
                          : compactFormatter.format(value),
            },
        ],
    };
}

function chartOptions(metric) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    title: (items) =>
                        items.length ? formatDate(items[0].label) : "",
                    label: (item) =>
                        `${metric.label}: ${formatValue(item.raw, metric.type)}`,
                },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: {
                    color: "#9ca3af",
                    callback: (_value, index) =>
                        formatDate(props.dailyRows[index]?.date),
                },
            },
            y: {
                beginAtZero: true,
                grid: { color: "#374151" },
                ticks: {
                    color: "#9ca3af",
                    callback: (value) =>
                        metric.type === "currency"
                            ? compactFormatter.format(value)
                            : metric.type === "percentage"
                              ? `${value}%`
                              : compactFormatter.format(value),
                },
            },
        },
    };
}

function sortDirection(column) {
    if (sort.value.column !== column) {
        return "none";
    }

    return sort.value.direction === "asc" ? "ascending" : "descending";
}

function sortIcon(column) {
    if (sort.value.column !== column) {
        return "↕";
    }

    return sort.value.direction === "asc" ? "↑" : "↓";
}

function toggleSort(column) {
    if (sort.value.column === column) {
        sort.value.direction =
            sort.value.direction === "asc" ? "desc" : "asc";

        return;
    }

    sort.value = { column, direction: "asc" };
}

async function copyTable() {
    const lines = [
        trendColumns.value.map((column) => column.label).join("\t"),
        ...filteredRows.value.map((row) =>
            trendColumns.value
                .map((column) => formatValue(row[column.key], column.type))
                .join("\t"),
        ),
    ];

    try {
        await copyTextToClipboard(lines.join("\n"));
        copyMessage.value = `${filteredRows.value.length} baris berhasil disalin.`;
    } catch (error) {
        copyMessage.value =
            error instanceof Error
                ? `Gagal menyalin tabel: ${error.message}`
                : "Gagal menyalin tabel.";
    }
}

function submitFilters() {
    form.get(route("performance.review"), {
        preserveScroll: true,
        preserveState: true,
    });
}
</script>

<template>
    <Head :title="reportTitle" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">
                        {{ reportTitle }}
                    </h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Tinjau tren kerja harian dan bandingkan hasil petugas selama periode terpilih.
                    </p>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ formatDate(filters.tglstart) }} – {{ formatDate(filters.tglend) }}
                </p>
            </div>
        </template>

        <div class="space-y-5">
            <form
                class="grid gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900 sm:grid-cols-2 xl:grid-cols-5"
                @submit.prevent="submitFilters"
            >
                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Pekerjaan
                    <select
                        v-model="form.report"
                        class="min-h-11 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="picking">Picking</option>
                        <option value="packing">Packing</option>
                    </select>
                </label>
                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Petugas
                    <select
                        v-model="form.operator"
                        required
                        class="min-h-11 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    >
                        <option value="" disabled>Pilih petugas</option>
                        <option
                            v-for="availableOperator in operators"
                            :key="availableOperator.id"
                            :value="availableOperator.id"
                        >
                            {{ availableOperator.label }}
                        </option>
                    </select>
                    <span v-if="form.errors.operator" class="text-xs text-rose-600 dark:text-rose-400">
                        {{ form.errors.operator }}
                    </span>
                </label>
                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Tanggal mulai
                    <input
                        v-model="form.tglstart"
                        type="date"
                        required
                        class="min-h-11 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                    <span v-if="form.errors.tglstart" class="text-xs text-rose-600 dark:text-rose-400">
                        {{ form.errors.tglstart }}
                    </span>
                </label>
                <label class="grid gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
                    Tanggal akhir
                    <input
                        v-model="form.tglend"
                        type="date"
                        required
                        class="min-h-11 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                    />
                    <span v-if="form.errors.tglend" class="text-xs text-rose-600 dark:text-rose-400">
                        {{ form.errors.tglend }}
                    </span>
                </label>
                <button
                    type="submit"
                    :disabled="form.processing || operators.length === 0"
                    class="min-h-11 self-end rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {{ form.processing ? "Memuat..." : "Tampilkan review" }}
                </button>
            </form>

            <div
                v-if="!operators.length"
                class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                role="status"
            >
                Belum ada petugas pada data picking atau packing.
            </div>

            <template v-else>
                <div class="flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">
                            {{ operator?.label ?? "Petugas" }}
                            <span class="font-normal text-gray-500 dark:text-gray-400">
                                · {{ filters.report === "picking" ? "Picking" : "Packing" }}
                            </span>
                        </h2>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            {{ contributionBasis }}
                        </p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                            Hari tanpa catatan pada pekerjaan yang dipilih dianggap tidak aktif: tidak ditampilkan di grafik atau tabel dan tidak masuk perhitungan kontribusi periode.
                        </p>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Tren membandingkan hari aktif pertama dengan hari aktif terakhir.
                    </p>
                </div>

                <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan kinerja petugas">
                    <article
                        v-for="metric in trendMetrics"
                        :key="metric.key"
                        class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900"
                    >
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ metric.label }}
                        </p>
                        <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">
                            {{ formatValue(metric.value, metric.type) }}
                        </p>
                        <p
                            class="mt-2 text-sm font-medium"
                            :class="
                                metric.direction === 'up'
                                    ? 'text-emerald-600 dark:text-emerald-400'
                                    : metric.direction === 'down'
                                      ? 'text-rose-600 dark:text-rose-400'
                                      : 'text-gray-500 dark:text-gray-400'
                            "
                        >
                            {{ formatTrend(metric) }}
                        </p>
                    </article>
                </section>

                <section class="grid gap-4 lg:grid-cols-2" aria-label="Grafik tren kinerja">
                    <article
                        v-for="metric in metrics"
                        :key="metric.key"
                        class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900"
                    >
                        <div class="mb-3">
                            <h3 class="font-semibold text-gray-900 dark:text-white">
                                Tren {{ metric.label.toLocaleLowerCase("id-ID") }}
                            </h3>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                {{ formatValue(metric.value, metric.type) }} selama periode terpilih
                            </p>
                        </div>
                        <div
                            v-if="dailyRows.length === 0"
                            class="flex h-64 items-center justify-center rounded-lg bg-gray-50 text-sm text-gray-500 dark:bg-gray-800/50 dark:text-gray-400"
                            role="status"
                        >
                            Tidak ada aktivitas pada periode ini.
                        </div>
                        <div v-else class="h-64">
                            <LineChart
                                :data="chartData(metric)"
                                :options="chartOptions(metric)"
                                :aria-label="`Tren harian ${metric.label.toLocaleLowerCase('id-ID')} untuk ${operator?.label ?? 'petugas'}`"
                            />
                        </div>
                    </article>
                </section>

                <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">
                            Rincian harian
                        </h2>
                    </div>
                    <div class="flex flex-col gap-3 border-b border-gray-200 p-3 sm:flex-row sm:items-center dark:border-gray-700">
                        <label class="sr-only" for="performance-review-search">
                            Cari rincian review
                        </label>
                        <input
                            id="performance-review-search"
                            v-model="search"
                            type="search"
                            placeholder="Cari tanggal atau nilai..."
                            class="min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white sm:max-w-sm"
                        />
                        <button
                            type="button"
                            class="min-h-11 rounded-lg border border-gray-300 px-4 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                            @click="copyTable"
                        >
                            Salin seluruh tabel
                        </button>
                        <p
                            v-if="copyMessage"
                            class="text-sm text-gray-600 dark:text-gray-300"
                            role="status"
                            aria-live="polite"
                        >
                            {{ copyMessage }}
                        </p>
                        <p class="text-sm text-gray-500 dark:text-gray-400 sm:ms-auto" aria-live="polite">
                            {{ filteredRows.length }} hari
                        </p>
                    </div>
                    <div class="overflow-x-auto touch-pan-x">
                        <table class="w-full min-w-[36rem] border-collapse text-sm">
                            <thead class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                <tr>
                                    <th
                                        v-for="column in trendColumns"
                                        :key="column.key"
                                        scope="col"
                                        :aria-sort="sortDirection(column.key)"
                                        class="whitespace-nowrap px-4 py-3 text-right first:text-left"
                                    >
                                        <button
                                            type="button"
                                            class="inline-flex min-h-9 items-center gap-2 rounded px-1 font-semibold hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:text-indigo-300"
                                            @click="toggleSort(column.key)"
                                        >
                                            {{ column.label }}
                                            <span aria-hidden="true">
                                                {{ sortIcon(column.key) }}
                                            </span>
                                        </button>
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr
                                    v-for="row in filteredRows"
                                    :key="row.date"
                                    class="text-gray-700 dark:text-gray-200"
                                >
                                    <td
                                        v-for="column in trendColumns"
                                        :key="column.key"
                                        class="whitespace-nowrap px-4 py-3 text-right first:text-left"
                                    >
                                        {{ formatValue(row[column.key], column.type) }}
                                    </td>
                                </tr>
                                <tr v-if="filteredRows.length === 0">
                                    <td
                                        :colspan="trendColumns.length"
                                        class="px-4 py-8 text-center text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            dailyRows.length === 0
                                                ? "Tidak ada aktivitas pada periode ini."
                                                : "Tidak ada rincian yang cocok dengan pencarian."
                                        }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </template>
        </div>
    </AuthenticatedLayout>
</template>
