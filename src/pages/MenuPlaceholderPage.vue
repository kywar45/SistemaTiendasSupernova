<template>
  <q-page class="menu-page">
    <section class="menu-page__content">
      <p class="menu-page__eyebrow">Menu actual</p>
      <h1>{{ title }}</h1>
    </section>
  </q-page>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()
const title = computed(() => route.meta.title || 'Inicio')
</script>

<style scoped>
.menu-page {
  min-height: 100vh;
  background: #ffffff;
  color: #1f1f1f;
}

.menu-page__content {
  display: flex;
  min-height: 100vh;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 32px;
  text-align: center;
}

.menu-page__eyebrow {
  margin: 0 0 8px;
  color: #1976d2;
  font-size: 13px;
  font-weight: 800;
  letter-spacing: 0.08em;
  text-transform: uppercase;
}

.menu-page h1 {
  margin: 0;
  font-size: clamp(42px, 7vw, 86px);
  font-weight: 900;
  line-height: 1;
}
</style>
