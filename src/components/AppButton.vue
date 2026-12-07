<script setup>
defineProps({
  href: { type: String, required: true },
  variant: { type: String, default: 'dark' }, // dark | light
});
</script>

<template>
  <a :href="href" class="btn" :class="variant"><slot /></a>
</template>

<style scoped>
.btn {
  display: inline-block;
  white-space: nowrap;
  padding: 0.7rem 1.45rem;
  border-radius: 999px;
  font-family: var(--font-title);
  font-weight: 700;
  font-size: 0.8125rem;
  text-decoration: none;
  transition: background 0.2s, color 0.2s, transform 0.2s;
}
.btn:hover, .btn:focus-visible { transform: translateY(-2px); }
.dark { background: var(--c-ink); color: #fff; }
.dark:hover, .dark:focus-visible { background: var(--c-pink); }
.light { background: #fff; color: var(--c-ink); }
.light:hover, .light:focus-visible { background: var(--c-sky); color: var(--c-pink); }
@media (prefers-reduced-motion: reduce) {
  .btn:hover, .btn:focus-visible { transform: none; }
}
</style>
