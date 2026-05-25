<template>
  <div class="compare-wrap">

    <!-- Sin fotos -->
    <div v-if="!beforeUrl && !afterUrl" class="compare-placeholder">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" width="32" height="32">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
      </svg>
      <span>Sin fotos</span>
    </div>

    <!-- Solo antes o solo después -->
    <div v-else-if="!beforeUrl || !afterUrl" class="compare-single">
      <img :src="beforeUrl || afterUrl" alt="Foto" class="single-img" />
      <span class="single-label">{{ beforeUrl ? 'Antes' : 'Después' }}</span>
    </div>

    <!-- Slider comparador antes/después -->
    <div
      v-else
      class="compare-slider-wrap"
      ref="wrapRef"
      @mousemove="onMove"
      @touchmove.prevent="onTouch"
    >
      <!-- Capa antes (fondo completo) -->
      <div class="compare-layer compare-before">
        <img :src="beforeUrl" alt="Antes" draggable="false" />
        <span class="photo-label label-before">Antes</span>
      </div>

      <!-- Capa después (clip dinámico) -->
      <div
        class="compare-layer compare-after"
        :style="{ clipPath: `inset(0 ${100 - sliderPos}% 0 0)` }"
      >
        <img :src="afterUrl" alt="Después" draggable="false" />
        <span class="photo-label label-after">Después</span>
      </div>

      <!-- Handle del slider -->
      <div class="compare-handle" :style="{ left: sliderPos + '%' }">
        <div class="handle-line"></div>
        <div class="handle-btn" aria-label="Arrastrar para comparar">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
            <path d="M8.59 16.59L4 12l4.59-4.59L7 6l-6 6 6 6zM15.41 16.59L20 12l-4.59-4.59L17 6l6 6-6 6z"/>
          </svg>
        </div>
        <div class="handle-line"></div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref } from 'vue'

const props = defineProps({
  beforeUrl: { type: String, default: null },
  afterUrl:  { type: String, default: null },
})

const sliderPos = ref(50)
const wrapRef   = ref(null)

function getRelativeX(clientX) {
  const rect = wrapRef.value.getBoundingClientRect()
  return Math.min(100, Math.max(0, ((clientX - rect.left) / rect.width) * 100))
}

function onMove(e) {
  if (!wrapRef.value) return
  sliderPos.value = getRelativeX(e.clientX)
}

function onTouch(e) {
  if (!wrapRef.value || !e.touches[0]) return
  sliderPos.value = getRelativeX(e.touches[0].clientX)
}
</script>

<style scoped>
.compare-wrap {
  width: 100%;
  aspect-ratio: 4 / 3;
  background: #f0f4f8;
  overflow: hidden;
  position: relative;
}

/* Sin fotos */
.compare-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  color: #9ca3af;
  font-size: 0.82rem;
}

/* Una sola foto */
.compare-single {
  position: relative;
  width: 100%;
  height: 100%;
}

.single-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.single-label {
  position: absolute;
  bottom: 0.5rem;
  left: 0.5rem;
  background: rgba(0, 0, 0, 0.55);
  color: #fff;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.2rem 0.6rem;
  border-radius: 20px;
}

/* Slider */
.compare-slider-wrap {
  position: relative;
  width: 100%;
  height: 100%;
  cursor: ew-resize;
  user-select: none;
  overflow: hidden;
}

.compare-layer {
  position: absolute;
  inset: 0;
}

.compare-layer img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  pointer-events: none;
  display: block;
}

.photo-label {
  position: absolute;
  bottom: 0.5rem;
  font-size: 0.72rem;
  font-weight: 700;
  padding: 0.2rem 0.6rem;
  border-radius: 20px;
  background: rgba(0, 0, 0, 0.55);
  color: #fff;
}

.label-before { left: 0.5rem; }
.label-after  { right: 0.5rem; }

.compare-handle {
  position: absolute;
  top: 0;
  bottom: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  transform: translateX(-50%);
  pointer-events: none;
  z-index: 3;
}

.handle-line {
  flex: 1;
  width: 2px;
  background: rgba(255, 255, 255, 0.9);
  box-shadow: 0 0 6px rgba(0, 0, 0, 0.3);
}

.handle-btn {
  width: 38px;
  height: 38px;
  border-radius: 50%;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.25);
  color: #164e63;
  flex-shrink: 0;
  transition: transform 0.15s;
}

.compare-slider-wrap:hover .handle-btn {
  transform: scale(1.08);
}
</style>
