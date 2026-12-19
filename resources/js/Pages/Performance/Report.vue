<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import { Head, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import PerformanceChart from "@/Components/PerformanceChart.vue";
import { copyTextToClipboard } from "@/clipboard";

const props = defineProps({
    report: {
        type: String,
        required: true,
    },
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
    dailyTotals: {
        type: Array,
        required: true,
    },
    rows: {
        type: Array,
        required: true,
    },
    totals: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    tglstart: props.filters.tglstart,
    tglend: props.filters.tglend,
});
const search = ref("");
const sort = ref({ column: "date", direction: "desc" });
const copyMessage = ref("");
const chartType = ref(props.report === "picking" ? "pie" : "doughnut");
const selectedOperatorId = ref(null);
const isDarkMode = ref(document.documentElement.classList.contains("dark"));
let themeObserver;
const numberFormatter = new Intl.NumberFormat("id-ID", {
    maximumFractionDigits: 0,
});
const currencyFormatter = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0,
});
const chartColors = [
    "#34d399",
    "#38bdf8",
    "#fbbf24",
    "#fb7185",
    "#a78bfa",
    "#2dd4bf",
    "#f97316",
    "#60a5fa",
    "#e879f9",
    "#a3e635",
    "#f43f5e",
    "#818cf8",
    "#facc15",
];
const chartTypes = [
    { key: "bar", label: "Batang" },
    { key: "pie", label: "Pie" },
    { key: "doughnut", label: "Donat" },
];
const operatorMetrics = computed(() =>
    props.report === "picking"
        ? [
              { key: "pbCount", label: "PB" },
              { key: "items", label: "ITEM" },
              { key: "amount", label: "RPH" },
              { key: "percentage", label: "%" },
          ]
        : [
              { key: "items", label: "ITEM" },
              { key: "percentage", label: "%" },
          ],
);
const columns = computed(() => [
    { key: "date", label: "Tanggal", type: "date" },
    { key: "totalItems", label: "Total · ITEM", type: "number" },
    ...(props.report === "picking"
        ? [
              {
                  key: "totalAmount",
                  label: "Total · RPH",
                  type: "currency",
              },
          ]
        : []),
    ...props.operators.flatMap((operator) =>
        operatorMetrics.value.map((metric) => ({
            key: `operator-${operator.id}-${metric.key}`,
            label: `${operator.label} · ${metric.label}`,
            operatorId: operator.id,
            metric: metric.key,
            type:
                metric.key === "amount"
                    ? "currency"
                    : metric.key === "percentage"
                      ? "percentage"
                      : "number",
        })),
    ),
]);
const summaryColumns = computed(() =>
    columns.value.filter(
        (column) => column.key === "totalItems" || column.key === "totalAmount",
    ),
);
const tableWidth = computed(
    () =>
        `${Math.max(
            760,
            260 +
                props.operators.length *
                    (props.report === "picking" ? 280 : 190),
        )}px`,
);
const rowsByDateAndOperator = computed(() => {
    const lookup = new Map();

    props.rows.forEach((row) => {
        lookup.set(`${row.date}\u0000${row.operatorId}`, row);
    });

    return lookup;
});
const chartDates = computed(() =>
    [...props.dailyTotals]
        .sort((first, second) => first.date.localeCompare(second.date)),
);
const selectedDates = computed(() => {
    const [startYear, startMonth, startDay] = props.filters.tglstart
        .split("-")
        .map(Number);
    const [endYear, endMonth, endDay] = props.filters.tglend
        .split("-")
        .map(Number);
    const currentDate = new Date(startYear, startMonth - 1, startDay);
    const endDate = new Date(endYear, endMonth - 1, endDay);
    const dates = [];

    while (currentDate <= endDate) {
        dates.push(
            `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, "0")}-${String(currentDate.getDate()).padStart(2, "0")}`,
        );
        currentDate.setDate(currentDate.getDate() + 1);
    }

    return dates;
});
const barChartData = computed(() => {
    const dates = chartDates.value.map((row) => row.date);
    const dayCount = dates.length;
    const barPercentage =
        dayCount <= 7 ? 0.58 : dayCount <= 14 ? 0.72 : dayCount <= 21 ? 0.84 : 0.98;
    const maxBarThickness =
        dayCount <= 7 ? 72 : dayCount <= 14 ? 52 : dayCount <= 21 ? 44 : 34;

    return {
        labels: dates,
        datasets: props.operators.map((operator, index) => ({
            label: operator.label,
            operatorId: operator.id,
            data: dates.map(
                (date) =>
                    rowsByDateAndOperator.value.get(`${date}\u0000${operator.id}`)
                        ?.percentage ?? 0,
            ),
            backgroundColor: chartColors[index % chartColors.length],
            borderColor: chartColors[index % chartColors.length],
            borderWidth: 1,
            borderRadius: 4,
            borderSkipped: false,
            maxBarThickness,
            categoryPercentage: dayCount <= 7 ? 0.78 : 1,
            barPercentage,
        })),
    };
});
const dailyPieCharts = computed(() =>
    selectedDates.value.map((date) => {
        const dailyOperators = props.operators.flatMap((operator, index) => {
            const row = rowsByDateAndOperator.value.get(
                `${date}\u0000${operator.id}`,
            );
            const metricValue =
                props.report === "picking"
                    ? Number(row?.amount ?? 0)
                    : Number(row?.items ?? 0);

            if (!Number.isFinite(metricValue) || metricValue <= 0) {
                return [];
            }

            return [
                {
                    ...operator,
                    metricValue,
                    color: chartColors[index % chartColors.length],
                },
            ];
        });

        return {
            date,
            operators: dailyOperators,
            data: {
                labels: dailyOperators.map((operator) => operator.label),
                datasets: [
                    {
                        label:
                            props.report === "picking" ? "RPH" : "Jumlah item",
                        operatorIds: dailyOperators.map((operator) => operator.id),
                        data: dailyOperators.map((operator) => operator.metricValue),
                        backgroundColor: dailyOperators.map(
                            (operator) => operator.color,
                        ),
                        borderColor: "#111827",
                        borderWidth: 2,
                        hoverOffset: 8,
                    },
                ],
            },
        };
    }),
);
const chartData = computed(() => barChartData.value);
const selectedOperator = computed(() =>
    props.operators.find(
        (operator) => operator.id === selectedOperatorId.value,
    ),
);
const selectedOperatorSummary = computed(() => {
    const operator = selectedOperator.value;

    if (!operator) {
        return null;
    }

    const dailyRows = chartDates.value.flatMap(({ date }) => {
        const row = rowsByDateAndOperator.value.get(
            `${date}\u0000${operator.id}`,
        );

        if (!row) {
            return [];
        }

        return [{ ...row, date }];
    });
    const totalItems = dailyRows.reduce((sum, row) => sum + Number(row.items), 0);
    const totalPbCount = dailyRows.reduce(
        (sum, row) => sum + Number(row.pbCount),
        0,
    );
    const totalAmount = dailyRows.reduce(
        (sum, row) => sum + Number(row.amount),
        0,
    );
    const totalMetric = props.report === "picking" ? totalAmount : totalItems;
    const rangeMetric = props.dailyTotals.reduce(
        (sum, row) =>
            sum +
            Number(
                props.report === "picking" ? row.amount : row.items,
            ),
        0,
    );

    return {
        operator,
        totalPbCount,
        totalItems,
        totalAmount,
        percentage: rangeMetric > 0 ? (totalMetric / rangeMetric) * 100 : 0,
        dailyRows,
    };
});
const chartOptions = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    layout: {
        padding: {
            left: 24,
            right: 24,
        },
    },
    ...(chartType.value === "bar"
        ? {
              interaction: {
                  mode: "index",
                  intersect: false,
              },
              scales: {
                  x: {
                      stacked: true,
                      offset: true,
                      grid: {
                          display: false,
                      },
                      ticks: {
                          color: "#9ca3af",
                          maxRotation: 0,
                          autoSkip: true,
                          maxTicksLimit: 20,
                      },
                  },
                  y: {
                      stacked: true,
                      beginAtZero: true,
                      max: 100,
                      grid: {
                          color: "#374151",
                          borderDash: [4, 5],
                      },
                      ticks: {
                          color: "#9ca3af",
                          stepSize: 20,
                          callback: (value) => `${value}%`,
                      },
                  },
              },
            }
        : {
              cutout: chartType.value === "doughnut" ? "58%" : undefined,
          }),
    plugins: {
        legend: {
            position: "bottom",
            labels: {
                color: isDarkMode.value ? "#d1d5db" : "#374151",
                usePointStyle: true,
                pointStyle: "circle",
                boxWidth: 10,
                padding: 18,
            },
        },
        tooltip: {
            backgroundColor: "#111827",
            borderColor: "#374151",
            borderWidth: 1,
            callbacks: {
                title: (items) => {
                    if (chartType.value !== "bar" || items.length === 0) {
                        return "";
                    }

                    return formatDate(items[0].label);
                },
                label: (item) => {
                    if (chartType.value === "bar") {
                        return `${item.dataset.label}: ${formatPercent(item.parsed.y)}`;
                    }

                    const value = Number(item.raw ?? 0);
                    const total = item.dataset.data.reduce(
                        (sum, current) => sum + Number(current ?? 0),
                        0,
                    );
                    const formattedValue =
                        props.report === "picking"
                            ? formatCurrency(value)
                            : `${formatNumber(value)} item`;
                    const percentage =
                        total > 0 ? (value / total) * 100 : 0;

                    return `${item.label}: ${formattedValue} (${formatPercent(percentage)})`;
                },
            },
        },
    },
    animation: {
        duration: 450,
    },
}));
const chartStyle = computed(() =>
    chartType.value === "bar"
        ? { width: "100%", height: "420px" }
        : {
              width: "100%",
              maxWidth: "720px",
              height: "420px",
              margin: "0 auto",
          },
);
const tableRows = computed(() => {
    const rowsByDate = new Map();

    props.rows.forEach((row) => {
        const operatorsForDate = rowsByDate.get(row.date) ?? {};
        operatorsForDate[row.operatorId] = row;
        rowsByDate.set(row.date, operatorsForDate);
    });

    return props.dailyTotals.map((dailyTotal) => ({
        date: dailyTotal.date,
        totalItems: Number(dailyTotal.items ?? 0),
        totalAmount: Number(dailyTotal.amount ?? 0),
        operatorValues: Object.fromEntries(
            props.operators.map((operator) => [
                operator.id,
                rowsByDate.get(dailyTotal.date)?.[operator.id] ?? {
                    items: 0,
                    amount: 0,
                    percentage: 0,
                },
            ]),
        ),
    }));
});
const filteredRows = computed(() => {
    const query = search.value.trim().toLocaleLowerCase("id-ID");
    const filtered = tableRows.value.filter((row) => {
        if (!query) {
            return true;
        }

        return [
            ...columns.value.map((column) =>
                String(columnValue(row, column))
                    .toLocaleLowerCase("id-ID"),
            ),
            ...props.operators.map((operator) =>
                operator.label.toLocaleLowerCase("id-ID"),
            ),
        ].some((value) => value.includes(query));
    });

    const direction = sort.value.direction === "asc" ? 1 : -1;

    return [...filtered].sort((first, second) => {
        const selectedColumn = columns.value.find(
            (column) => column.key === sort.value.column,
        );
        const firstValue = columnValue(first, selectedColumn);
        const secondValue = columnValue(second, selectedColumn);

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
const totalLabel = computed(() =>
    props.report === "picking" ? "Nilai picking" : "Petugas aktif",
);
const totalValue = computed(() =>
    props.report === "picking"
        ? formatCurrency(props.totals.amount)
        : numberFormatter.format(props.totals.operators),
);

watch(
    () => [props.filters.tglstart, props.filters.tglend],
    ([tglstart, tglend]) => {
        form.defaults({ tglstart, tglend });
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
        return String(value);
    }

    return new Intl.DateTimeFormat("id-ID", {
        day: "2-digit",
        month: "short",
        year: "numeric",
    }).format(new Date(year, month - 1, day));
}

function columnValue(row, column) {
    if (!column) {
        return "";
    }

    if (column.key === "date") {
        return row.date;
    }

    if (column.key === "totalItems") {
        return row.totalItems;
    }

    if (column.key === "totalAmount") {
        return row.totalAmount;
    }

    return row.operatorValues[column.operatorId]?.[column.metric] ?? 0;
}

function operatorColumn(operator, metric) {
    return columns.value.find(
        (column) =>
            column.operatorId === operator.id &&
            column.metric === metric.key,
    );
}

function sortDirection(columnKey) {
    if (sort.value.column !== columnKey) {
        return "none";
    }

    return sort.value.direction === "asc" ? "ascending" : "descending";
}

function sortIcon(columnKey) {
    if (sort.value.column !== columnKey) {
        return "↕";
    }

    return sort.value.direction === "asc" ? "↑" : "↓";
}

function columnText(row, column) {
    const value = columnValue(row, column);

    if (column.type === "date") {
        return formatDate(row.date);
    }

    if (column.type === "currency") {
        return formatCurrency(value);
    }

    if (column.type === "percentage") {
        return formatPercent(value);
    }

    return formatNumber(value);
}

function toggleSort(column) {
    if (sort.value.column === column.key) {
        sort.value.direction =
            sort.value.direction === "asc" ? "desc" : "asc";

        return;
    }

    sort.value = { column: column.key, direction: "asc" };
}

async function copyTable() {
    const lines = [
        columns.value
            .map((column) => column.label.replace(" · ", " - "))
            .join("\t"),
        ...filteredRows.value.map((row) =>
            columns.value
                .map((column) => columnText(row, column))
                .join("\t"),
        ),
    ];

    try {
        await copyTextToClipboard(lines.join("\n"));
        copyMessage.value = `${filteredRows.value.length} baris tabel berhasil disalin.`;
    } catch (error) {
        copyMessage.value =
            error instanceof Error
                ? `Gagal menyalin tabel: ${error.message}`
                : "Gagal menyalin tabel.";
    }
}

function submitFilters() {
    form.get(route(`performance.${props.report}`), {
        preserveScroll: true,
        preserveState: true,
    });
}

function showOperatorSummary(operatorId) {
    selectedOperatorId.value = operatorId;
    window.addEventListener("keydown", closeOperatorSummaryOnEscape);
}

function closeOperatorSummary() {
    selectedOperatorId.value = null;
    window.removeEventListener("keydown", closeOperatorSummaryOnEscape);
}

function closeOperatorSummaryOnEscape(event) {
    if (event.key === "Escape") {
        closeOperatorSummary();
    }
}

onMounted(() => {
    themeObserver = new MutationObserver(() => {
        isDarkMode.value = document.documentElement.classList.contains("dark");
    });
    themeObserver.observe(document.documentElement, {
        attributes: true,
        attributeFilter: ["class"],
    });
});

onBeforeUnmount(() => {
    window.removeEventListener("keydown", closeOperatorSummaryOnEscape);
    themeObserver?.disconnect();
});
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
                        Kontribusi kerja harian berdasarkan akun petugas di
                        TBMASTER_USER.
                    </p>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ formatDate(filters.tglstart) }} – {{ formatDate(filters.tglend) }}
                </p>
            </div>
        </template>

        <div class="space-y-5">
            <form
                class="flex flex-wrap items-end gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900"
                @submit.prevent="submitFilters"
            >
                <label class="grid min-w-40 gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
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
                <label class="grid min-w-40 gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-200">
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
                    :disabled="form.processing"
                    class="min-h-11 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-wait disabled:opacity-60"
                >
                    {{ form.processing ? "Memuat..." : "Tampilkan" }}
                </button>
            </form>

            <section class="grid gap-3 sm:grid-cols-3" aria-label="Ringkasan performa">
                <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Total item</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ formatNumber(totals.items) }}</p>
                </article>
                <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ totalLabel }}</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ totalValue }}</p>
                </article>
                <article class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Petugas terdata</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ formatNumber(totals.operators) }}</p>
                </article>
            </section>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                    <div>
                        <h2 class="font-semibold text-gray-900 dark:text-white">
                            Kontribusi {{ report }} per hari
                        </h2>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            {{ chartType === "bar"
                                ? "Picking dihitung dari persentase RPH; packing dari persentase jumlah item."
                                : "Pie dan donat menampilkan kontribusi petugas untuk setiap tanggal terpilih." }}
                            Petugas dengan nilai nol disembunyikan.
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-2" role="group" aria-label="Pilih jenis grafik">
                        <button
                            v-for="type in chartTypes"
                            :key="type.key"
                            type="button"
                            :aria-pressed="chartType === type.key"
                            class="min-h-11 rounded-lg border px-4 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-indigo-500"
                            :class="
                                chartType === type.key
                                    ? 'border-indigo-600 bg-indigo-600 text-white'
                                    : 'border-gray-300 text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800'
                            "
                            @click="chartType = type.key"
                        >
                            {{ type.label }}
                        </button>
                    </div>
                </div>
                <div v-if="dailyTotals.length && operators.length" class="p-3 sm:p-4">
                    <div
                        v-if="chartType === 'bar'"
                        class="overflow-x-auto"
                    >
                        <div :style="chartStyle">
                            <PerformanceChart
                                :type="chartType"
                                :data="chartData"
                                :options="chartOptions"
                                :aria-label="`Grafik kontribusi ${report} harian menurut nama petugas`"
                                @operator-select="showOperatorSummary"
                            />
                        </div>
                    </div>
                    <div
                        v-else
                        class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
                    >
                        <article
                            v-for="dailyChart in dailyPieCharts"
                            :key="dailyChart.date"
                            class="min-w-0 rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                        >
                            <h3 class="mb-2 text-sm font-semibold text-gray-800 dark:text-gray-100">
                                {{ formatDate(dailyChart.date) }}
                            </h3>
                            <div
                                v-if="dailyChart.operators.length"
                                class="h-[360px] w-full"
                            >
                                <PerformanceChart
                                    :type="chartType"
                                    :data="dailyChart.data"
                                    :options="chartOptions"
                                    :aria-label="`Grafik kontribusi ${report} tanggal ${formatDate(dailyChart.date)} menurut nama petugas`"
                                    @operator-select="showOperatorSummary"
                                />
                            </div>
                            <p
                                v-else
                                class="flex h-[360px] items-center justify-center text-center text-sm text-gray-500 dark:text-gray-400"
                                role="status"
                            >
                                Tidak ada kontribusi pada tanggal ini.
                            </p>
                        </article>
                    </div>
                </div>
                <p
                    v-else-if="!dailyTotals.length"
                    class="px-4 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                    role="status"
                >
                    Tidak ada data {{ report }} pada rentang tanggal ini.
                </p>
                <p
                    v-else
                    class="px-4 py-12 text-center text-sm text-gray-500 dark:text-gray-400"
                    role="status"
                >
                    Tidak ada petugas dengan kontribusi di atas nol pada rentang tanggal ini.
                </p>
            </section>

            <section class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-900">
                <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Rincian petugas</h2>
                </div>
                <div class="flex flex-col gap-3 border-b border-gray-200 p-3 sm:flex-row sm:items-center dark:border-gray-700">
                    <label class="sr-only" for="performance-search">Cari rincian performa</label>
                    <input
                        id="performance-search"
                        v-model="search"
                        type="search"
                        placeholder="Cari tanggal, petugas, atau nilai..."
                        class="min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white sm:max-w-sm"
                    />
                    <button
                        type="button"
                        class="min-h-11 rounded-lg border border-gray-300 px-4 text-sm font-semibold text-gray-700 transition hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                        @click="copyTable"
                    >
                        Salin seluruh tabel
                    </button>
                    <p v-if="copyMessage" class="text-sm text-gray-600 dark:text-gray-300" role="status" aria-live="polite">
                        {{ copyMessage }}
                    </p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 sm:ms-auto" aria-live="polite">
                        {{ filteredRows.length }} baris
                    </p>
                </div>
                <div class="overflow-x-auto touch-pan-x">
                    <table
                        class="w-full border-collapse text-sm"
                        :style="{ minWidth: tableWidth }"
                    >
                        <thead class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                            <tr>
                                <th
                                    rowspan="2"
                                    scope="col"
                                    :aria-sort="sortDirection('date')"
                                    class="sticky left-0 z-20 min-w-32 whitespace-nowrap bg-gray-100 px-3 py-3 text-left dark:bg-gray-800"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center gap-2 rounded px-1 font-semibold hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:text-indigo-300"
                                        @click="toggleSort(columns[0])"
                                    >
                                        Tanggal
                                        <span aria-hidden="true">{{ sortIcon("date") }}</span>
                                    </button>
                                </th>
                                <th
                                    :colspan="summaryColumns.length"
                                    scope="colgroup"
                                    class="whitespace-nowrap px-3 py-3 text-center"
                                >
                                    Total
                                </th>
                                <th
                                    v-for="operator in operators"
                                    :key="operator.id"
                                    :colspan="operatorMetrics.length"
                                    scope="colgroup"
                                    class="min-w-40 whitespace-nowrap border-l border-gray-300 px-3 py-3 text-center dark:border-gray-600"
                                >
                                    <button
                                        type="button"
                                        class="min-h-11 rounded px-2 font-semibold hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:text-indigo-300"
                                        aria-haspopup="dialog"
                                        :aria-label="`Lihat ringkasan ${operator.label}`"
                                        @click="showOperatorSummary(operator.id)"
                                    >
                                        {{ operator.label }}
                                    </button>
                                </th>
                            </tr>
                            <tr>
                                <th
                                    v-for="column in summaryColumns"
                                    :key="column.key"
                                    scope="col"
                                    :aria-sort="sortDirection(column.key)"
                                    class="whitespace-nowrap px-3 py-2 text-right"
                                >
                                    <button
                                        type="button"
                                        class="inline-flex min-h-9 items-center gap-2 rounded px-1 font-semibold hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:text-indigo-300"
                                        @click="toggleSort(column)"
                                    >
                                        {{ column.label.split(" · ")[1] }}
                                        <span aria-hidden="true">{{ sortIcon(column.key) }}</span>
                                    </button>
                                </th>
                                <template v-for="operator in operators" :key="operator.id">
                                    <th
                                        v-for="metric in operatorMetrics"
                                        :key="`${operator.id}-${metric.key}`"
                                        scope="col"
                                        :aria-sort="sortDirection(operatorColumn(operator, metric).key)"
                                        class="whitespace-nowrap border-l border-gray-200 px-3 py-2 text-right dark:border-gray-700"
                                    >
                                        <button
                                            type="button"
                                            class="inline-flex min-h-9 items-center gap-2 rounded px-1 font-semibold hover:text-indigo-600 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:hover:text-indigo-300"
                                            @click="toggleSort(operatorColumn(operator, metric))"
                                        >
                                            {{ metric.label }}
                                            <span aria-hidden="true">
                                                {{ sortIcon(operatorColumn(operator, metric).key) }}
                                            </span>
                                        </button>
                                    </th>
                                </template>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr
                                v-for="row in filteredRows"
                                :key="row.date"
                                class="text-gray-700 dark:text-gray-200"
                            >
                                <td
                                    class="sticky left-0 z-10 whitespace-nowrap bg-white px-3 py-2.5 font-semibold dark:bg-gray-900"
                                >
                                    {{ formatDate(row.date) }}
                                </td>
                                <td
                                    v-for="column in columns.slice(1)"
                                    :key="column.key"
                                    class="whitespace-nowrap px-3 py-2.5 text-right"
                                >
                                    {{ columnText(row, column) }}
                                </td>
                            </tr>
                            <tr v-if="filteredRows.length === 0">
                                <td
                                    :colspan="columns.length"
                                    class="px-4 py-10 text-center text-gray-500 dark:text-gray-400"
                                >
                                    Tidak ada rincian yang cocok dengan pencarian.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <div
                v-if="selectedOperatorSummary"
                class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/60 p-3 sm:p-6"
                @click.self="closeOperatorSummary"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="operator-summary-title"
                    class="max-h-[90vh] w-full max-w-3xl overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900"
                >
                    <header class="flex items-start justify-between gap-4 border-b border-gray-200 p-4 dark:border-gray-700">
                        <div>
                            <h2
                                id="operator-summary-title"
                                class="text-lg font-semibold text-gray-900 dark:text-white"
                            >
                                Ringkasan {{ selectedOperatorSummary.operator.label }}
                            </h2>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {{ formatDate(filters.tglstart) }} – {{ formatDate(filters.tglend) }}
                            </p>
                        </div>
                        <button
                            type="button"
                            class="min-h-11 min-w-11 rounded-lg border border-gray-300 px-3 text-sm font-semibold text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800"
                            aria-label="Tutup ringkasan petugas"
                            @click="closeOperatorSummary"
                        >
                            Tutup
                        </button>
                    </header>
                    <div class="max-h-[calc(90vh-76px)] space-y-4 overflow-y-auto overscroll-contain p-4">
                        <div
                            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4"
                            aria-label="Total kontribusi petugas"
                        >
                            <article class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    Total PB
                                </p>
                                <p class="mt-1 text-lg font-bold text-gray-900 dark:text-white">
                                    {{ formatNumber(selectedOperatorSummary.totalPbCount) }}
                                </p>
                            </article>
                            <article class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    Total item
                                </p>
                                <p class="mt-1 text-lg font-bold text-gray-900 dark:text-white">
                                    {{ formatNumber(selectedOperatorSummary.totalItems) }}
                                </p>
                            </article>
                            <article
                                v-if="report === 'picking'"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    Total RPH
                                </p>
                                <p class="mt-1 text-lg font-bold text-gray-900 dark:text-white">
                                    {{ formatCurrency(selectedOperatorSummary.totalAmount) }}
                                </p>
                            </article>
                            <article class="rounded-lg border border-gray-200 p-3 dark:border-gray-700">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">
                                    Kontribusi rentang
                                </p>
                                <p class="mt-1 text-lg font-bold text-gray-900 dark:text-white">
                                    {{ formatPercent(selectedOperatorSummary.percentage) }}
                                </p>
                            </article>
                        </div>
                        <div class="overflow-x-auto touch-pan-x">
                            <table class="w-full min-w-[32rem] text-sm">
                                <thead class="bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                    <tr>
                                        <th scope="col" class="whitespace-nowrap px-3 py-2 text-left">
                                            Tanggal
                                        </th>
                                        <th
                                            v-if="report === 'picking'"
                                            scope="col"
                                            class="whitespace-nowrap px-3 py-2 text-right"
                                        >
                                            PB
                                        </th>
                                        <th scope="col" class="whitespace-nowrap px-3 py-2 text-right">
                                            Item
                                        </th>
                                        <th
                                            v-if="report === 'picking'"
                                            scope="col"
                                            class="whitespace-nowrap px-3 py-2 text-right"
                                        >
                                            RPH
                                        </th>
                                        <th scope="col" class="whitespace-nowrap px-3 py-2 text-right">
                                            Kontribusi harian
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 text-gray-700 dark:divide-gray-800 dark:text-gray-200">
                                    <tr
                                        v-for="row in selectedOperatorSummary.dailyRows"
                                        :key="row.date"
                                    >
                                        <td class="whitespace-nowrap px-3 py-2">
                                            {{ formatDate(row.date) }}
                                        </td>
                                        <td
                                            v-if="report === 'picking'"
                                            class="whitespace-nowrap px-3 py-2 text-right"
                                        >
                                            {{ formatNumber(row.pbCount) }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">
                                            {{ formatNumber(row.items) }}
                                        </td>
                                        <td
                                            v-if="report === 'picking'"
                                            class="whitespace-nowrap px-3 py-2 text-right"
                                        >
                                            {{ formatCurrency(row.amount) }}
                                        </td>
                                        <td class="whitespace-nowrap px-3 py-2 text-right">
                                            {{ formatPercent(row.percentage) }}
                                        </td>
                                    </tr>
                                    <tr v-if="selectedOperatorSummary.dailyRows.length === 0">
                                        <td
                                            :colspan="report === 'picking' ? 5 : 3"
                                            class="px-3 py-6 text-center text-gray-500 dark:text-gray-400"
                                        >
                                            Tidak ada kontribusi pada rentang ini.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
