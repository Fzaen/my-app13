<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import {
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    DoughnutController,
    Legend,
    LinearScale,
    PieController,
    Tooltip,
} from "chart.js";

const barValueLabels = {
    id: "bar-value-labels",
    afterDatasetsDraw(chart) {
        if (chart.config.type !== "bar") {
            return;
        }

        const { ctx } = chart;

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            if (!chart.isDatasetVisible(datasetIndex)) {
                return;
            }

            const meta = chart.getDatasetMeta(datasetIndex);

            meta.data.forEach((bar, valueIndex) => {
                const value = Number(dataset.data[valueIndex]);
                const { x, y, base, width } = bar.getProps(
                    ["x", "y", "base", "width"],
                    true,
                );
                const height = Math.abs(base - y);

                if (!Number.isFinite(value) || height < 22 || width < 24) {
                    return;
                }

                ctx.save();
                ctx.font = "600 10px sans-serif";
                ctx.fillStyle = "#ffffff";
                ctx.textAlign = "center";
                ctx.textBaseline = "middle";
                ctx.fillText(`${value.toLocaleString("id-ID", {
                    maximumFractionDigits: 1,
                })}%`, x, (base + y) / 2);
                ctx.restore();
            });
        });
    },
};

const arcValueLabels = {
    id: "arc-value-labels",
    afterDatasetsDraw(chart) {
        if (!["pie", "doughnut"].includes(chart.config.type)) {
            return;
        }

        const dataset = chart.data.datasets[0];
        const meta = chart.getDatasetMeta(0);

        if (!dataset || !meta) {
            return;
        }

        const values = dataset.data.map((value) => Number(value));
        const total = values.reduce(
            (sum, value, index) =>
                chart.getDataVisibility(index) && Number.isFinite(value)
                    ? sum + Math.max(value, 0)
                    : sum,
            0,
        );

        if (total <= 0) {
            return;
        }

        const { ctx } = chart;
        const formatter = new Intl.NumberFormat("id-ID", {
            notation: "compact",
            maximumFractionDigits: 1,
        });

        meta.data.forEach((arc, index) => {
            const value = values[index];

            if (
                !chart.getDataVisibility(index) ||
                !Number.isFinite(value) ||
                value <= 0
            ) {
                return;
            }

            const {
                x,
                y,
                startAngle,
                endAngle,
                innerRadius,
                outerRadius,
            } = arc.getProps(
                [
                    "x",
                    "y",
                    "startAngle",
                    "endAngle",
                    "innerRadius",
                    "outerRadius",
                ],
                true,
            );
            const radius = (innerRadius + outerRadius) / 2;
            const label = `${formatter.format(value)} · ${Math.round((value / total) * 100)}%`;
            const angle = (startAngle + endAngle) / 2;

            ctx.save();
            ctx.font = "600 11px sans-serif";

            if (
                (endAngle - startAngle) * radius <
                    ctx.measureText(label).width + 12 ||
                outerRadius - innerRadius < 22
            ) {
                ctx.restore();

                return;
            }

            const labelX = x + Math.cos(angle) * radius;
            const labelY = y + Math.sin(angle) * radius;

            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.lineWidth = 3;
            ctx.strokeStyle = "#111827";
            ctx.fillStyle = "#ffffff";
            ctx.strokeText(label, labelX, labelY);
            ctx.fillText(label, labelX, labelY);
            ctx.restore();
        });
    },
};

Chart.register(
    ArcElement,
    BarController,
    BarElement,
    CategoryScale,
    DoughnutController,
    Legend,
    LinearScale,
    PieController,
    Tooltip,
    barValueLabels,
    arcValueLabels,
);

const props = defineProps({
    data: {
        type: Object,
        required: true,
    },
    options: {
        type: Object,
        required: true,
    },
    ariaLabel: {
        type: String,
        required: true,
    },
    type: {
        type: String,
        default: "bar",
        validator: (value) => ["bar", "pie", "doughnut"].includes(value),
    },
});
const emit = defineEmits(["operator-select"]);

const canvas = ref(null);
let chart = null;

const copyChartData = (data) => ({
    labels: [...data.labels],
    datasets: data.datasets.map((dataset) => ({
        ...dataset,
        data: [...dataset.data],
        ...(dataset.operatorIds
            ? { operatorIds: [...dataset.operatorIds] }
            : {}),
    })),
});

const handleChartClick = (event, _elements, currentChart) => {
    const [element] = currentChart.getElementsAtEventForMode(
        event,
        "nearest",
        { intersect: true },
        true,
    );

    if (!element) {
        return;
    }

    const dataset = currentChart.data.datasets[element.datasetIndex];
    const operatorId =
        currentChart.config.type === "bar"
            ? dataset.operatorId
            : dataset.operatorIds?.[element.index];

    if (operatorId) {
        emit("operator-select", operatorId);
    }
};

const createChart = () => {
    chart = new Chart(canvas.value, {
        type: props.type,
        data: copyChartData(props.data),
        options: { ...props.options, onClick: handleChartClick },
    });
};

const updateChart = () => {
    if (!chart) {
        return;
    }

    if (chart.config.type !== props.type) {
        chart.destroy();
        createChart();

        return;
    }

    chart.data = copyChartData(props.data);
    chart.options = { ...props.options, onClick: handleChartClick };
    chart.update();
};

onMounted(() => {
    createChart();
});

watch(
    () => [props.data, props.options],
    updateChart,
    { deep: true },
);

onBeforeUnmount(() => {
    chart?.destroy();
    chart = null;
});
</script>

<template>
    <div class="relative h-full w-full">
        <canvas
            ref="canvas"
            role="img"
            :aria-label="ariaLabel"
        ></canvas>
    </div>
</template>
