<script setup>
import DashboardHeader from "./components/DashboardHeader.vue";
import DashboardSidebar from "./components/DashboardSidebar.vue";
import CountWidget from "./components/CountWidget.vue";
import SalesKpiWidget from "./components/SalesKpiWidget.vue";
import SalesChartWidget from "./components/SalesChartWidget.vue";

import { onMounted, ref } from "vue";

const totalVisits = ref(null);
const newComments = ref(null);
const newPosts = ref(null);
const salesKpis = ref(null);
const salesPoints = ref([]);
const bounceRate = ref(null);
const newClients = ref(null);
const conversionRate = ref(null);
const totalSales = ref(null);
const totalCost = ref(null);

async function loadData(url, onData) {
    try {
        const response = await fetch(url);

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        onData(data);
    } catch (error) {
        console.error(`Не удалось загрузить ${url}`, error);
    }
}

onMounted(() => {
    loadData("/api/visits", (data) => {
        totalVisits.value = data.totalVisits;
    });
    loadData("/api/comments/new", (data) => {
        newComments.value = data.newComments;
    });
    loadData("/api/sales/daily", (data) => {
        salesPoints.value = data.points;
    });
    loadData("/api/posts/new", (data) => {
        newPosts.value = data.newPosts;
    });
    loadData("/api/traffic/bounce-rate", (data) => {
        bounceRate.value = data.bounceRate;
    });
    loadData("/api/clients/new", (data) => {
        newClients.value = data.newClients;
    });
    loadData("/api/traffic/conversion", (data) => {
        conversionRate.value = data.conversionRate;
    });
    loadData("/api/sales/total", (data) => {
        totalSales.value = data.totalSales;
    });
    loadData("/api/expenses/total", (data) => {
        totalCost.value = data.totalCost;
    });
    loadData("/api/sales/kpis", (data) => {
        salesKpis.value = data;

        nextTick(() => {
            const sectionId = window.location.hash.slice(1);

            if (sectionId === "sales-chart" || sectionId === "sales-kpi") {
                document.getElementById(sectionId)?.scrollIntoView();
            }
        });
    });
});
</script>

<template>
    <div class="dashboard-layout">
        <DashboardHeader></DashboardHeader>
        <DashboardSidebar></DashboardSidebar>

        <main id="overview">
            <h1>Панель аналитики</h1>

            <div id="summary" class="widget-grid mt-3">
                <CountWidget
                    title="Посещения"
                    :count="totalVisits"
                ></CountWidget>
                <CountWidget
                    title="Новые комментарии"
                    :count="newComments"
                ></CountWidget>
                <CountWidget
                    title="Новые публикации"
                    :count="newPosts"
                ></CountWidget>
                <CountWidget
                    title="Показатель отказов"
                    :count="bounceRate"
                    suffix="%"
                ></CountWidget>
                <CountWidget
                    title="Новые клиенты"
                    :count="newClients"
                ></CountWidget>
                <CountWidget
                    title="Конверсия в покупку"
                    :count="conversionRate"
                    suffix="%"
                ></CountWidget>
                <CountWidget
                    title="Выручка за месяц"
                    :count="totalSales"
                    suffix=" ₽"
                ></CountWidget>
                <CountWidget
                    title="Расходы за месяц"
                    :count="totalCost"
                    suffix=" ₽"
                ></CountWidget>
            </div>

            <SalesChartWidget
                id="sales-chart"
                :points="salesPoints"
            ></SalesChartWidget>
            <SalesKpiWidget
                v-if="salesKpis"
                id="sales-kpi"
                :current="salesKpis.current"
                :previous="salesKpis.previous"
            ></SalesKpiWidget>
        </main>
    </div>
</template>

<style scoped>
.dashboard-layout {
    display: grid;
    grid-template-columns: 240px minmax(0, 1fr);
    grid-template-areas:
        "header header"
        "sidebar main";
    gap: 1rem;
    min-height: 100vh;
    align-content: start;
    background-color: #f5f7fa;
}

.dashboard-header {
    grid-area: header;
}

.dashboard-sidebar {
    grid-area: sidebar;
}

#overview {
    grid-area: main;
    padding: 0 1rem 1.5rem;
}

.widget-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 1rem;
}

@media (max-width: 768px) {
    .dashboard-layout {
        grid-template-columns: minmax(0, 1fr);
        grid-template-areas:
            "header"
            "sidebar"
            "main";
    }
    .widget-grid {
        grid-template-columns: 1fr;
    }
}
</style>
