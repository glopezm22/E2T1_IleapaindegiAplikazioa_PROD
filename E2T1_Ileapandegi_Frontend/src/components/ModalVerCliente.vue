<template>
  <div class="modal-overlay" @click.self="cerrar">
    <div class="modal-panel" role="dialog" aria-modal="true">

      <div class="modal-header">
        <h2 class="modal-title">{{ cliente.name }} {{ cliente.surnames }}</h2>
        <button class="modal-close-btn" type="button" @click="cerrar" :aria-label="t('modal.close')">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
      </div>

      <div class="modal-body">
        <div class="avatar-row">
          <div class="avatar-wrap">
            <img src="@/assets/img/user.png" alt="Avatar" class="avatar-img" />
          </div>
          <div class="client-name-info">
            <p class="client-fullname">{{ form.name }} {{ form.surnames }}</p>
            <p class="client-id">ID: {{ cliente.id }}</p>
          </div>
        </div>

        <div class="fields-grid">
          <div class="field-group">
            <label>{{ t('modal.name') }}</label>
            <input v-model="form.name" type="text" class="field-input" disabled />
          </div>

          <div class="field-group">
            <label>{{ t('modal.surnames') }}</label>
            <input v-model="form.surnames" type="text" class="field-input" disabled />
          </div>

          <div class="field-group full-width">
            <label>{{ t('modal.email') }}</label>
            <input v-model="form.email" type="email" class="field-input" :class="{ 'field-error': errores.email }" />
            <span v-if="errores.email" class="error-text">{{ errores.email }}</span>
          </div>

          <div class="field-group full-width">
            <label>{{ t('modal.phone') }}</label>
            <input v-model="form.telephone" type="text" class="field-input" :class="{ 'field-error': errores.telephone }" />
            <span v-if="errores.telephone" class="error-text">{{ errores.telephone }}</span>
          </div>

          <div class="field-group full-width">
            <label>{{ t('modal.observations') }}</label>
            <textarea
              v-model="form.observations"
              rows="3"
              class="field-input"
              :placeholder="t('modal.no_observations')"
            ></textarea>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button class="btn-modal-cancel" type="button" @click="cerrar">{{ t('modal.cancel') }}</button>
        <button class="btn-modal-save" type="button" @click="guardar">{{ t('modal.save') }}</button>
      </div>

    </div>
  </div>
</template>

<script setup>
import { reactive, watch } from 'vue'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()

const props = defineProps({
  cliente: { type: Object, required: true }
})

const emit = defineEmits(['cerrar', 'guardar'])

const form = reactive({
  name: '',
  surnames: '',
  email: '',
  telephone: '',
  observations: ''
})

const errores = reactive({ email: '', telephone: '' })

function validarForm() {
  errores.email = ''
  errores.telephone = ''
  let valido = true

  if (form.email) {
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.email)) {
      errores.email = t('modal.invalid_email')
      valido = false
    }
  }

  if (form.telephone) {
    const numeros = form.telephone.replace(/\D/g, '')
    if (!/^\d{9}$/.test(numeros)) {
      errores.telephone = t('modal.invalid_phone')
      valido = false
    }
  }

  return valido
}

watch(
  () => props.cliente,
  (newCliente) => {
    form.name         = newCliente?.name         ?? ''
    form.surnames     = newCliente?.surnames     ?? ''
    form.email        = newCliente?.email        ?? ''
    form.telephone    = newCliente?.telephone    ?? ''
    form.observations = newCliente?.observations ?? ''
  },
  { immediate: true }
)

function cerrar() {
  emit('cerrar')
}

function guardar() {
  if (!validarForm()) return
  emit('guardar', { ...form, id: props.cliente.id })
  emit('cerrar')
}
</script>

<style scoped>
.modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.55);
  backdrop-filter: blur(2px);
  display: flex;
  justify-content: center;
  align-items: center;
  z-index: 1050;
  padding: 1rem;
}

.modal-panel {
  background: #fff;
  border-radius: 14px;
  width: 100%;
  max-width: 460px;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
  display: flex;
  flex-direction: column;
}

.modal-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 1.25rem 1.5rem 1rem;
  border-bottom: 1px solid #e8ecef;
}

.modal-title {
  font-size: 1.1rem;
  font-weight: 700;
  color: #1a2332;
  margin: 0;
}

.modal-close-btn {
  width: 32px;
  height: 32px;
  border-radius: 8px;
  border: none;
  background: #f1f3f5;
  color: #555;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: background 0.2s, color 0.2s;
  flex-shrink: 0;
}

.modal-close-btn:hover {
  background: #e74c3c;
  color: #fff;
}

.modal-body {
  padding: 1.25rem 1.5rem;
  flex: 1;
}

.avatar-row {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.25rem;
  padding-bottom: 1rem;
  border-bottom: 1px solid #f0f2f5;
}

.avatar-wrap {
  flex-shrink: 0;
}

.avatar-img {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  object-fit: cover;
  border: 3px solid #82d8d8;
}

.client-fullname {
  font-weight: 700;
  font-size: 1rem;
  color: #1a2332;
  margin: 0 0 0.2rem;
}

.client-id {
  font-size: 0.8rem;
  color: #888;
  margin: 0;
}

.fields-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.85rem;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 0.3rem;
}

.field-group.full-width {
  grid-column: 1 / -1;
}

.field-group label {
  font-size: 0.78rem;
  font-weight: 600;
  color: #555;
  text-transform: uppercase;
  letter-spacing: 0.4px;
}

.field-input {
  padding: 0.5rem 0.75rem;
  border: 1.5px solid #dde1e7;
  border-radius: 8px;
  font-size: 0.9rem;
  font-family: inherit;
  background: #fff;
  color: #1a2332;
  transition: border-color 0.2s;
  width: 100%;
}

.field-input:focus {
  outline: none;
  border-color: #82d8d8;
  box-shadow: 0 0 0 3px rgba(130, 216, 216, 0.15);
}

.field-input:disabled {
  background: #f8fafc;
  color: #777;
  cursor: default;
}

.field-input.field-error {
  border-color: #e74c3c;
}

textarea.field-input {
  resize: vertical;
  min-height: 80px;
}

.error-text {
  font-size: 0.75rem;
  color: #e74c3c;
}

.modal-footer {
  display: flex;
  gap: 0.75rem;
  padding: 1rem 1.5rem 1.25rem;
  border-top: 1px solid #e8ecef;
  justify-content: flex-end;
}

.btn-modal-cancel {
  padding: 0.6rem 1.25rem;
  border: 1.5px solid #dde1e7;
  border-radius: 8px;
  background: #fff;
  color: #555;
  font-weight: 600;
  font-size: 0.9rem;
  cursor: pointer;
  transition: background 0.2s, border-color 0.2s;
}

.btn-modal-cancel:hover {
  background: #f5f5f5;
  border-color: #bbb;
}

.btn-modal-save {
  padding: 0.6rem 1.5rem;
  border: none;
  border-radius: 8px;
  background: linear-gradient(135deg, #82d8d8 0%, #5fc5c5 100%);
  color: #fff;
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  transition: filter 0.2s, transform 0.1s;
  box-shadow: 0 2px 8px rgba(130, 216, 216, 0.35);
}

.btn-modal-save:hover {
  filter: brightness(1.05);
  transform: translateY(-1px);
}

.btn-modal-save:active {
  transform: translateY(0);
}

@media (max-width: 480px) {
  .modal-panel {
    max-width: 100%;
    border-radius: 12px 12px 0 0;
    max-height: 95vh;
    align-self: flex-end;
  }

  .modal-overlay {
    align-items: flex-end;
    padding: 0;
  }

  .fields-grid {
    grid-template-columns: 1fr;
  }

  .field-group.full-width {
    grid-column: 1;
  }

  .modal-footer {
    flex-direction: column-reverse;
  }

  .btn-modal-cancel,
  .btn-modal-save {
    width: 100%;
    text-align: center;
  }
}
</style>