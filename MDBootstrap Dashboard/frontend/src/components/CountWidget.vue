<script setup>
defineProps({
    title: {
        type: String,
        required: true,
    },
    count: {
        type: Number,
        default: null,
    },
    suffix: {
        type: String,
        default: "",
    },
});
</script>

<template>
    <section class="card">
        <div class="card-body">
            <h2 class="card-title">{{ title }}</h2>
            <p class="card-text">
                {{
                    count === null
                        ? "-"
                        : count.toLocaleString("ru-RU") + suffix
                }}
            </p>
        </div>
    </section>
</template>
