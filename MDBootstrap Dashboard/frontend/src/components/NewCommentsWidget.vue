<script setup>
defineProps({
    count: {
        type: Number,
        default: null,
    },
});
</script>

<template>
    <section class="card">
        <div class="card-body">
            <h2 class="card-title">Новые комментарии</h2>
            <p class="card-text">{{ count ?? "-" }}</p>
        </div>
    </section>
</template>
