<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from "vue";
import {
    CategoryScale,
    Chart,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Title,
    Tooltip,
} from "chart.js";

const alwaysVisibleValueLabels = {
    id: "always-visible-value-labels",
    afterDatasetsDraw(chart) {
        const { ctx, chartArea } = chart;
        const labelsByIndex = new Map();

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            if (!chart.isDatasetVisible(datasetIndex)) {
                return;
            }

            const meta = chart.getDatasetMeta(datasetIndex);
            const formatter = dataset.valueLabelFormatter;
            const offset = dataset.valueLabelOffset ?? -16;
            const fontSize = chart.width < 600 ? 9 : 10;

            meta.data.forEach((point, pointIndex) => {
                const rawValue = dataset.data[pointIndex];

                if (rawValue === null || !Number.isFinite(Number(rawValue))) {
                    return;
                }

                const value = Number(rawValue);
                const text = formatter
                    ? formatter(value)
                    : new Intl.NumberFormat("id-ID", {
                          maximumFractionDigits: 0,
                      }).format(value);
                const { x, y } = point.getProps(["x", "y"], true);
                const labelHeight = fontSize + 6;
                const labels = labelsByIndex.get(pointIndex) ?? [];
                ctx.save();
                ctx.font = `600 ${fontSize}px sans-serif`;
                const labelWidth = Math.ceil(ctx.measureText(text).width + 8);
                ctx.restore();

                labels.push({
                    x,
                    y: y + offset,
                    text,
                    width: labelWidth,
                    height: labelHeight,
                    color: dataset.borderColor,
                });
                labelsByIndex.set(pointIndex, labels);
            });
        });

        labelsByIndex.forEach((labels) => {
            labels.sort((first, second) => first.y - second.y);
            let previousY = chartArea.top - labels[0].height / 2 - 2;

            labels.forEach((label) => {
                label.y = Math.max(label.y, previousY + label.height + 2);
                previousY = label.y;
            });

            const lastLabel = labels[labels.length - 1];
            const lowerBound = chartArea.bottom - lastLabel.height / 2;
            const shiftUp = Math.max(0, lastLabel.y - lowerBound);

            if (shiftUp > 0) {
                labels.forEach((label) => {
                    label.y -= shiftUp;
                });
            }

            const firstLabel = labels[0];
            const upperBound = chartArea.top + firstLabel.height / 2;
            const shiftDown = Math.max(0, upperBound - firstLabel.y);

            labels.forEach((label) => {
                label.y += shiftDown;
            });

            labels.forEach((label) => {
                ctx.save();
                ctx.font = `600 ${label.height - 6}px sans-serif`;
                ctx.textAlign = "center";
                ctx.textBaseline = "middle";
                ctx.fillStyle = "rgba(3, 7, 18, 0.94)";
                ctx.strokeStyle = label.color;
                ctx.lineWidth = 1;
                ctx.fillRect(
                    label.x - label.width / 2,
                    label.y - label.height / 2,
                    label.width,
                    label.height,
                );
                ctx.strokeRect(
                    label.x - label.width / 2,
                    label.y - label.height / 2,
                    label.width,
                    label.height,
                );
                ctx.fillStyle = "#f9fafb";
                ctx.fillText(label.text, label.x, label.y);
                ctx.restore();
            });
        });
    },
};

Chart.register(
    CategoryScale,
    Filler,
    LineController,
    LineElement,
    LinearScale,
    PointElement,
    Title,
    Tooltip,
    alwaysVisibleValueLabels,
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
});

const canvas = ref(null);
let chart = null;

const copyChartData = (data) => ({
    labels: [...data.labels],
    datasets: data.datasets.map((dataset) => ({
        ...dataset,
        data: [...dataset.data],
    })),
});

const updateChart = () => {
    if (!chart) {
        return;
    }

    chart.data = copyChartData(props.data);
    chart.options = props.options;
    chart.update();
};

onMounted(() => {
    chart = new Chart(canvas.value, {
        type: "line",
        data: copyChartData(props.data),
        options: props.options,
    });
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
