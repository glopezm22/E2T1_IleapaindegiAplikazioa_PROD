<template>
  <div class="content">
    <div class="content2">
      <h1>{{ $t('portfolio.title') }}</h1>

      <!-- Filtros -->
      <div class="portfolio-filters">
        <div class="filter-group">
          <label>{{ $t('portfolio.filterStudent') }}</label>
          <select v-model="filtroEstudiante" class="filter-select">
            <option value="">{{ $t('portfolio.allStudents') }}</option>
            <option v-for="s in estudiantes" :key="s.id" :value="s.id">
              {{ s.name }} {{ s.surnames }}
            </option>
          </select>
        </div>

        <div class="filter-group">
          <label>{{ $t('portfolio.filterType') }}</label>
          <select v-model="filtroTipo" class="filter-select">
            <option value="">{{ $t('portfolio.allTypes') }}</option>
            <option v-for="tipo in tipos" :key="tipo.value" :value="tipo.value">
              {{ tipo.label }}
            </option>
          </select>
        </div>

        <button class="btn-add" @click="abrirSubir">
          + {{ $t('portfolio.upload') }}
        </button>
      </div>

      <!-- Cargando -->
      <div v-if="cargando" class="portfolio-loading">
        <div class="spinner"></div>
        <p>{{ $t('portfolio.loading') }}</p>
      </div>

      <!-- Sin resultados -->
      <div v-else-if="entradas.length === 0" class="empty-state">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
            d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        <p>{{ $t('portfolio.noEntries') }}</p>
      </div>

      <!-- Grid de entradas -->
      <div v-else class="portfolio-grid">
        <div v-for="entrada in entradas" :key="entrada.id" class="portfolio-card">

          <span class="card-type-badge" :class="`badge-tipo-${entrada.type}`">
            {{ tipoLabel(entrada.type) }}
          </span>

          <!-- Comparador -->
          <PortfolioCompare
            :before-url="fotoUrl(entrada, 'before')"
            :after-url="fotoUrl(entrada, 'after')"
          />

          <div class="card-info">
            <p class="card-title">{{ entrada.title || tipoLabel(entrada.type) }}</p>
            <p v-if="entrada.student" class="card-student">
              {{ entrada.student.name }} {{ entrada.student.surnames }}
            </p>
            <p v-if="entrada.description" class="card-desc">{{ entrada.description }}</p>
            <p class="card-date">{{ formatFecha(entrada.created_at) }}</p>
          </div>

          <div class="card-actions">
            <button class="btn-tabla-delete" @click="confirmarEliminar(entrada)">
              <i class="bi bi-trash"></i>
            </button>
          </div>

        </div>
      </div>

      <!-- Modal subir -->
      <PortfolioUploadModal
        v-if="mostrarSubir"
        :estudiantes="estudiantes"
        @cerrar="mostrarSubir = false"
        @guardado="onEntradaGuardada"
      />

      <!-- Confirmación eliminación -->
      <ModalConfirmacion
        :mostrar="mostrarConfirmEliminar"
        :mensaje="mensajeEliminar"
        @confirmar="eliminarEntrada"
        @cancelar="mostrarConfirmEliminar = false"
      />
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import PortfolioCompare from '@/components/PortfolioCompare.vue'
import PortfolioUploadModal from '@/components/PortfolioUploadModal.vue'
import ModalConfirmacion from '@/components/ModalConfirmacion.vue'
import { getPortfolioEntries, deletePortfolioEntry, getStudents } from '@/services/api'

const { t } = useI18n()

const entradas               = ref([])
const estudiantes            = ref([])
const cargando               = ref(false)
const mostrarSubir           = ref(false)
const mostrarConfirmEliminar = ref(false)
const entradaAEliminar       = ref(null)
const mensajeEliminar        = ref('')
const filtroEstudiante       = ref('')
const filtroTipo             = ref('')

const tipos = [
  { value: 'corte',       label: t('portfolio.corte') },
  { value: 'color',       label: t('portfolio.color') },
  { value: 'mecha',       label: t('portfolio.mecha') },
  { value: 'tratamiento', label: t('portfolio.tratamiento') },
  { value: 'otro',        label: t('portfolio.otro') },
]

function tipoLabel(value) {
  return tipos.find(tipo => tipo.value === value)?.label ?? value
}

function fotoUrl(entrada, tipo) {
  return entrada.photos?.find(p => p.photo_type === tipo)?.url ?? null
}

function formatFecha(iso) {
  if (!iso) return ''
  return new Date(iso).toLocaleDateString('es-ES', {
    day: '2-digit', month: 'short', year: 'numeric'
  })
}

async function cargarEntradas() {
  cargando.value = true
  try {
    const params = {}
    if (filtroEstudiante.value) params.student_id = filtroEstudiante.value
    if (filtroTipo.value)       params.type        = filtroTipo.value
    entradas.value = await getPortfolioEntries(params)
  } catch (e) {
    console.error(e)
  } finally {
    cargando.value = false
  }
}

async function cargarEstudiantes() {
  try {
    estudiantes.value = (await getStudents()).data || []
  } catch (e) {
    console.error(e)
  }
}

function abrirSubir() {
  mostrarSubir.value = true
}

function onEntradaGuardada() {
  mostrarSubir.value = false
  cargarEntradas()
}

function confirmarEliminar(entrada) {
  entradaAEliminar.value = entrada
  mensajeEliminar.value  = t('portfolio.deleteConfirm', {
    title: entrada.title || tipoLabel(entrada.type)
  })
  mostrarConfirmEliminar.value = true
}

async function eliminarEntrada() {
  if (!entradaAEliminar.value) return
  try {
    await deletePortfolioEntry(entradaAEliminar.value.id)
    await cargarEntradas()
  } catch (e) {
    console.error(e)
  } finally {
    mostrarConfirmEliminar.value = false
    entradaAEliminar.value = null
  }
}

watch([filtroEstudiante, filtroTipo], () => cargarEntradas())

onMounted(() => {
  cargarEntradas()
  cargarEstudiantes()
})
</script>

<style scoped>
.portfolio-filters {
  display: flex;
  align-items: flex-end;
  gap: 1rem;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
}

.filter-group {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  min-width: 180px;
}

.filter-group label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #555;
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.filter-select {
  padding: 0.5rem 0.75rem;
  border: 1.5px solid #dde1e7;
  border-radius: 8px;
  font-size: 0.9rem;
  font-family: inherit;
  background: #fff;
  cursor: pointer;
  transition: border-color 0.2s;
}

.filter-select:focus {
  outline: none;
  border-color: #82d8d8;
}

.portfolio-loading {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 1rem;
  padding: 3rem;
  color: #888;
}

.spinner {
  width: 36px;
  height: 36px;
  border: 3px solid #e2e8f0;
  border-top-color: #82d8d8;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.portfolio-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 1.25rem;
}

.portfolio-card {
  background: #fff;
  border-radius: 14px;
  border: 1.5px solid #e8ecef;
  overflow: hidden;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.06);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
  position: relative;
}

.portfolio-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(0, 0, 0, 0.10);
}

.card-type-badge {
  position: absolute;
  top: 0.6rem;
  left: 0.6rem;
  padding: 0.2rem 0.7rem;
  border-radius: 20px;
  font-size: 0.72rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  z-index: 2;
  backdrop-filter: blur(4px);
}

.badge-tipo-corte       { background: rgba(130, 216, 216, 0.9); color: #164e63; }
.badge-tipo-color       { background: rgba(155, 89, 182, 0.9);  color: #fff; }
.badge-tipo-mecha       { background: rgba(243, 156, 18, 0.9);  color: #fff; }
.badge-tipo-tratamiento { background: rgba(39, 174, 96, 0.9);   color: #fff; }
.badge-tipo-otro        { background: rgba(149, 165, 166, 0.9); color: #fff; }

.card-info {
  padding: 0.85rem 1rem;
}

.card-title {
  font-weight: 700;
  font-size: 0.95rem;
  color: #1a2332;
  margin: 0 0 0.25rem;
}

.card-student {
  font-size: 0.82rem;
  color: #1f8aa0;
  font-weight: 600;
  margin: 0 0 0.25rem;
}

.card-desc {
  font-size: 0.82rem;
  color: #6b7280;
  margin: 0 0 0.35rem;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.card-date {
  font-size: 0.75rem;
  color: #9ca3af;
  margin: 0;
}

.card-actions {
  padding: 0 1rem 0.85rem;
  display: flex;
  justify-content: flex-end;
}

@media (max-width: 480px) {
  .portfolio-filters {
    flex-direction: column;
    align-items: stretch;
  }

  .filter-group {
    min-width: unset;
  }

  .portfolio-grid {
    grid-template-columns: 1fr;
  }
}
</style>
