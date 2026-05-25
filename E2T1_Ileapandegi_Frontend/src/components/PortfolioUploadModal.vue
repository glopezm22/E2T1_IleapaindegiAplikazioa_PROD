<template>
  <div class="modal-overlay" @click.self="$emit('cerrar')">
    <div class="modal modal-md" role="dialog" aria-modal="true">

      <div class="modal-header">
        <h2>{{ $t('portfolio.uploadTitle') }}</h2>
        <button class="cerrar-btn" type="button" @click="$emit('cerrar')">✕</button>
      </div>

      <div class="modal-body">
        <!-- Alumno -->
        <div class="form-group">
          <label>{{ $t('portfolio.student') }} *</label>
          <select
            v-model="form.student_id"
            :class="['field-input', { 'field-error': errores.student_id }]"
          >
            <option value="">{{ $t('portfolio.selectStudent') }}</option>
            <option v-for="s in props.estudiantes" :key="s.id" :value="s.id">
              {{ s.name }} {{ s.surnames }}
            </option>
          </select>
          <span v-if="errores.student_id" class="error-msg">{{ errores.student_id }}</span>
        </div>

        <!-- Tipo -->
        <div class="form-group">
          <label>{{ $t('portfolio.type') }} *</label>
          <select
            v-model="form.type"
            :class="['field-input', { 'field-error': errores.type }]"
          >
            <option value="">{{ $t('portfolio.selectType') }}</option>
            <option value="corte">{{ $t('portfolio.corte') }}</option>
            <option value="color">{{ $t('portfolio.color') }}</option>
            <option value="mecha">{{ $t('portfolio.mecha') }}</option>
            <option value="tratamiento">{{ $t('portfolio.tratamiento') }}</option>
            <option value="otro">{{ $t('portfolio.otro') }}</option>
          </select>
          <span v-if="errores.type" class="error-msg">{{ errores.type }}</span>
        </div>

        <!-- Título -->
        <div class="form-group">
          <label>{{ $t('portfolio.titleLabel') }}</label>
          <input
            v-model="form.title"
            type="text"
            class="field-input"
            :placeholder="$t('portfolio.titlePlaceholder')"
          />
        </div>

        <!-- Descripción -->
        <div class="form-group">
          <label>{{ $t('portfolio.description') }}</label>
          <textarea
            v-model="form.description"
            rows="2"
            class="field-input"
            :placeholder="$t('portfolio.descriptionPlaceholder')"
          ></textarea>
        </div>

        <!-- Zona de fotos -->
        <div class="photos-row">
          <!-- ANTES -->
          <div class="photo-upload-section">
            <div class="photo-section-label">
              <span class="photo-badge badge-before">Antes</span>
              {{ $t('portfolio.beforePhotos') }}
            </div>
            <div
              class="drop-zone"
              @click="triggerInput('before')"
              @dragover.prevent
              @drop.prevent="onDrop($event, 'before')"
            >
              <input
                ref="inputBefore"
                type="file"
                accept="image/*"
                multiple
                hidden
                @change="onFileChange($event, 'before')"
              />
              <div v-if="previews.before.length === 0" class="drop-hint">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                  <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>
                </svg>
                <span>{{ $t('portfolio.uploadHint') }}</span>
              </div>
              <div v-else class="preview-grid">
                <div v-for="(url, i) in previews.before" :key="i" class="preview-item">
                  <img :src="url" alt="preview" />
                  <button type="button" class="remove-preview" @click.stop="removePreview('before', i)">✕</button>
                </div>
              </div>
            </div>
          </div>

          <!-- DESPUÉS -->
          <div class="photo-upload-section">
            <div class="photo-section-label">
              <span class="photo-badge badge-after">Después</span>
              {{ $t('portfolio.afterPhotos') }}
            </div>
            <div
              class="drop-zone"
              @click="triggerInput('after')"
              @dragover.prevent
              @drop.prevent="onDrop($event, 'after')"
            >
              <input
                ref="inputAfter"
                type="file"
                accept="image/*"
                multiple
                hidden
                @change="onFileChange($event, 'after')"
              />
              <div v-if="previews.after.length === 0" class="drop-hint">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                  <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/>
                </svg>
                <span>{{ $t('portfolio.uploadHint') }}</span>
              </div>
              <div v-else class="preview-grid">
                <div v-for="(url, i) in previews.after" :key="i" class="preview-item">
                  <img :src="url" alt="preview" />
                  <button type="button" class="remove-preview" @click.stop="removePreview('after', i)">✕</button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <p v-if="errorGeneral" class="error-msg" style="margin-top: 0.5rem;">{{ errorGeneral }}</p>
      </div>

      <div class="modal-footer">
        <button class="btn-cancel" type="button" @click="$emit('cerrar')" :disabled="guardando">
          {{ $t('modal.cancel') }}
        </button>
        <button class="btn-primary" type="button" @click="guardar" :disabled="guardando">
          {{ guardando ? $t('portfolio.saving') : $t('portfolio.save') }}
        </button>
      </div>

    </div>
  </div>
</template>

<script setup>
import { ref, reactive } from 'vue'
import { useI18n } from 'vue-i18n'
import { createPortfolioEntry } from '@/services/api'

const { t } = useI18n()

const props = defineProps({
  estudiantes: { type: Array, default: () => [] }
})

const emit = defineEmits(['cerrar', 'guardado'])

const inputBefore  = ref(null)
const inputAfter   = ref(null)
const guardando    = ref(false)
const errorGeneral = ref('')

const form = reactive({
  student_id:  '',
  type:        '',
  title:       '',
  description: '',
})

const errores = reactive({ student_id: '', type: '' })

const files    = reactive({ before: [], after: [] })
const previews = reactive({ before: [], after: [] })

function triggerInput(tipo) {
  if (tipo === 'before') inputBefore.value?.click()
  else inputAfter.value?.click()
}

function onFileChange(event, tipo) {
  addFiles(Array.from(event.target.files), tipo)
  event.target.value = ''
}

function onDrop(event, tipo) {
  const dropped = Array.from(event.dataTransfer.files).filter(f => f.type.startsWith('image/'))
  addFiles(dropped, tipo)
}

function addFiles(newFiles, tipo) {
  for (const file of newFiles) {
    if (files[tipo].length >= 5) break
    files[tipo].push(file)
    previews[tipo].push(URL.createObjectURL(file))
  }
}

function removePreview(tipo, index) {
  URL.revokeObjectURL(previews[tipo][index])
  files[tipo].splice(index, 1)
  previews[tipo].splice(index, 1)
}

function validar() {
  errores.student_id = ''
  errores.type       = ''
  let ok = true
  if (!form.student_id) { errores.student_id = t('portfolio.errors.studentRequired'); ok = false }
  if (!form.type)        { errores.type       = t('portfolio.errors.typeRequired');    ok = false }
  return ok
}

async function guardar() {
  if (!validar()) return
  guardando.value    = true
  errorGeneral.value = ''

  try {
    const data = new FormData()
    data.append('student_id', form.student_id)
    data.append('type',       form.type)
    if (form.title)       data.append('title',       form.title)
    if (form.description) data.append('description', form.description)
    files.before.forEach(f => data.append('before_photos[]', f))
    files.after.forEach(f  => data.append('after_photos[]',  f))

    await createPortfolioEntry(data)
    emit('guardado')
  } catch (e) {
    if (e.status === 422 && e.data?.message) {
      errorGeneral.value = e.data.message
    } else if (e.status === 401) {
      errorGeneral.value = 'Sesión expirada. Recarga la página.'
    } else {
      errorGeneral.value = t('portfolio.errors.saveFailed')
    }
    console.error('[Portfolio] guardar error:', e)
  } finally {
    guardando.value = false
  }
}
</script>

<style scoped>
/* Asegura visibilidad frente al display:none de Bootstrap en .modal */
.modal {
  display: flex;
  flex-direction: column;
}

.field-input {
  padding: 0.5rem 0.75rem;
  border: 1.5px solid #dde1e7;
  border-radius: 8px;
  font-size: 0.9rem;
  font-family: inherit;
  background: #fff;
  width: 100%;
  transition: border-color 0.2s;
}

.field-input:focus {
  outline: none;
  border-color: #82d8d8;
  box-shadow: 0 0 0 3px rgba(130, 216, 216, 0.15);
}

.field-input.field-error {
  border-color: #e74c3c;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
  margin-bottom: 0.9rem;
}

.form-group label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #555;
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.photos-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
  margin-top: 0.25rem;
}

.photo-section-label {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-size: 0.78rem;
  font-weight: 600;
  color: #555;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  margin-bottom: 0.4rem;
}

.photo-badge {
  padding: 0.15rem 0.5rem;
  border-radius: 20px;
  font-size: 0.68rem;
  font-weight: 700;
}

.badge-before { background: #e8f4fc; color: #164e63; }
.badge-after  { background: #e8f8f0; color: #1a6835; }

.drop-zone {
  border: 2px dashed #dde1e7;
  border-radius: 10px;
  min-height: 120px;
  cursor: pointer;
  transition: border-color 0.2s, background 0.2s;
  overflow: hidden;
}

.drop-zone:hover {
  border-color: #82d8d8;
  background: #f5fffe;
}

.drop-hint {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 120px;
  gap: 0.5rem;
  color: #9ca3af;
  font-size: 0.8rem;
  pointer-events: none;
}

.preview-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(60px, 1fr));
  gap: 0.4rem;
  padding: 0.5rem;
}

.preview-item {
  position: relative;
  aspect-ratio: 1;
}

.preview-item img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 6px;
}

.remove-preview {
  position: absolute;
  top: -4px;
  right: -4px;
  width: 18px;
  height: 18px;
  border-radius: 50%;
  border: none;
  background: #e74c3c;
  color: #fff;
  font-size: 9px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  line-height: 1;
}

.error-msg {
  font-size: 0.78rem;
  color: #e74c3c;
}

@media (max-width: 480px) {
  .photos-row {
    grid-template-columns: 1fr;
  }
}
</style>
