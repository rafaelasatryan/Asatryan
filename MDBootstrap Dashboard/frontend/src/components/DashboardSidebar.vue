<script setup>
import { onBeforeUnmount, onMounted, ref } from "vue";

const sections = [
    { id: "overview", label: "Обзор" },
    { id: "summary", label: "Сводка" },
    { id: "sales-chart", label: "График продаж" },
    { id: "sales-kpi", label: "Показатели продаж" },
];

const activeSection = ref("overview");

function updateActiveSection() {
    activeSection.value = window.location.hash.slice(1) || "overview";
}

onMounted(() => {
    updateActiveSection();
    window.addEventListener("hashchange", updateActiveSection);
});

onBeforeUnmount(() => {
    window.removeEventListener("hashchange", updateActiveSection);
});
</script>

<template>
    <aside class="dashboard-sidebar px-3">
        <nav class="list-group" aria-label="Меню дашборда">
            <a
                v-for="section in sections"
                :key="section.id"
                :href="`#${section.id}`"
                :class="{ active: section.id === activeSection }"
                :aria-current="section.id === activeSection ? 'location' : null"
                class="list-group-item list-group-item-action"
            >
                {{ section.label }}
            </a>
        </nav>
    </aside>
</template>
