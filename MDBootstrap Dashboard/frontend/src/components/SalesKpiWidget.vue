<script setup>
import { computed } from "vue";

const props = defineProps({
    current: { type: Object, required: true },
    previous: { type: Object, required: true },
});

const integer = new Intl.NumberFormat("ru-RU");
const rubles = new Intl.NumberFormat("ru-RU", {
    style: "currency",
    currency: "RUB",
    minimumFractionDigits: 0,
});
const percent = new Intl.NumberFormat("ru-RU", {
    style: "percent",
    maximumFractionDigits: 1,
});

const metrics = [
    {
        key: "productViews",
        label: "Просмотры карточек товаров",
        formatter: integer,
    },
    { key: "purchases", label: "Покупки", formatter: integer },
    { key: "quantity", label: "Продано единиц", formatter: integer },
    { key: "revenue", label: "Выручка", formatter: rubles },
    { key: "averagePrice", label: "Средняя цена единицы", formatter: rubles },
];

function format(value, formatter, showPlus = false) {
    if (value === null) {
        return "-";
    }

    const prefix = showPlus && value > 0 ? "+" : "";
    return prefix + formatter.format(value);
}

const rows = computed(() =>
    metrics.map(({ key, label, formatter }) => {
        const current = props.current[key];
        const previous = props.previous[key];

        const difference =
            current === null || previous === null ? null : current - previous;

        const change =
            difference === null || previous === 0
                ? null
                : difference / previous;

        return {
            key,
            label,
            current: format(current, formatter),
            previous: format(previous, formatter),
            difference: format(difference, formatter, true),
            change: format(change, percent, true),
        };
    }),
);
</script>

<template>
    <section class="card mt-3">
        <div class="card-body">
            <h2 class="card-title">Показатели продаж</h2>

            <div class="table-responsive">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Показатель</th>
                            <th scope="col">Последние 7 дней</th>
                            <th scope="col">Предыдущие 7 дней</th>
                            <th scope="col">Разница</th>
                            <th scope="col">Изменение, %</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="row in rows" :key="row.key">
                            <th scope="row">{{ row.label }}</th>
                            <td>{{ row.current }}</td>
                            <td>{{ row.previous }}</td>
                            <td>{{ row.difference }}</td>
                            <td>{{ row.change }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>
