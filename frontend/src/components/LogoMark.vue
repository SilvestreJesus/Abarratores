<script setup>
// Logo de Abarrotes Izaguirre: toldo de tienda + letra "I" (también funciona como anaquel).
defineProps({ size: { type: Number, default: 40 } })
</script>

<template>
  <svg :width="size" :height="size" viewBox="0 0 64 64" role="img" aria-label="Abarrotes Izaguirre">
    <rect width="64" height="64" rx="16" fill="#0b4a45" />
    <path d="M14 12h36l4 10a5.5 5.5 0 0 1-11 0 5.5 5.5 0 0 1-11 0 5.5 5.5 0 0 1-11 0 5.5 5.5 0 0 1-11 0z" fill="#ffb020" />
    <path d="M14 12h36l1.6 4H12.4z" fill="#ffd27a" />
    <path d="M22 30h20a2 2 0 0 1 0 6h-6v10h6a2 2 0 0 1 0 6H22a2 2 0 0 1 0-6h6V36h-6a2 2 0 0 1 0-6z" fill="#fff" />
  </svg>
</template>
