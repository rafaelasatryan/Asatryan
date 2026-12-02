<script setup>
import { onMounted, onBeforeUnmount, ref, computed, watch } from "vue";
import Chart from "chart.js/auto";

const props = defineProps({
    points: { type: Array, required: true },
});

const labels = computed(() => props.points.map((point) => point.day));
const values = computed(() => props.points.map((point) => point.purchases));

const canvas = ref(null);
let chart;

onMounted(() => {
    chart = new Chart(canvas.value, {
        type: "line",
        data: {
            labels: labels.value,
            datasets: [
                {
                    label: "Покупки",
                    data: values.value,
                    borderColor: "#3b71ca",
                },
            ],
        },
        options: {
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
        },
    });
});

watch([labels, values], ([nextLabels, nextValues]) => {
    if (!chart) return;

    chart.data.labels = nextLabels;
    chart.data.datasets[0].data = nextValues;
    chart.update();
});

onBeforeUnmount(() => chart?.destroy());
</script>

<template>
    <section class="card mt-3">
        <div class="card-body">
            <h2 class="card-title">Продажи</h2>
            <div class="sales-chart">
                <canvas
                    ref="canvas"
                    role="img"
                    aria-label="Количество покупок по дням"
                ></canvas>
            </div>
        </div>
    </section>
</template>

<style scoped>
.sales-chart {
    position: relative;
    height: 260px;
}
</style>
