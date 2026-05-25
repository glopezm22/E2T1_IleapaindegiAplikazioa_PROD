<template>
  <div class="tab-section grupos-grid">

    <!-- ===== Crear Grupo ===== -->
    <div class="col">
      <h2>{{ t('parameters.createGroup') }}</h2>

      <form @submit.prevent="crearGrupo">
        <div class="form-group">
          <label>{{ t('table.name') }}</label>
          <input v-model="nuevoGrupo.name" required />
        </div>

        <button type="submit" class="btn-primary">
          {{ t('parameters.createGroup') }}
        </button>
      </form>
    </div>

    <!-- ===== Asignar Estudiantes ===== -->
    <div class="col">
      <h2>{{ t('parameters.assignUsersToGroup') }}</h2>

      <form @submit.prevent="asignarEstudiantes">
        <div class="form-group">
          <label>{{ t('parameters.selectGroup') }}</label>
          <select v-model="grupoSeleccionado">
            <option disabled value="">
              {{ t('parameters.selectGroup') }}
            </option>
            <option
              v-for="g in groups"
              :key="g.id"
              :value="g.id"
            >
              {{ g.name }}
            </option>
          </select>
        </div>

        <div class="form-group">
          <label>{{ t('parameters.searchGroupUser') }}</label>
          <input v-model="buscarUsuarioGrupo" />
        </div>

        <div class="checkbox-list">
          <div
            v-for="u in estudiantesParaAsignar"
            :key="u.id"
            class="checkbox-item"
          >
            <input
              type="checkbox"
              :value="u.id"
              v-model="estudiantesSeleccionados"
              :disabled="!grupoSeleccionado"
            />
            <label>
              {{ u.name }} {{ u.surnames }}
              <span v-if="u.group_id && u.group_id !== grupoSeleccionado" class="student-group-tag">
                {{ grupoNombre(u.group_id) }}
              </span>
            </label>
          </div>
        </div>

        <p v-if="errorAsignar" class="error-inline">{{ errorAsignar }}</p>

        <button type="submit" class="btn-primary">
          {{ t('parameters.assignUsersBtn') }}
        </button>
      </form>
    </div>

    <!-- ===== Gestión de Grupos ===== -->
    <div class="col">
      <h2>{{ t('parameters.groupManagement') }}</h2>

      <div
        v-for="g in groups"
        :key="g.id"
        class="group-row"
      >
        <span>{{ g.name }}</span>

        <div class="actions">
          <button
            class="btn-primary"
            @click="openEditGrupo(g)"
          >
            {{ t('inventory.edit') }}
          </button>

          <button
            class="btn-danger"
            @click="openDeleteGrupo(g)"
          >
            {{ t('inventory.delete') }}
          </button>
        </div>
      </div>
    </div>

    <!-- ===== Modal Editar Grupo ===== -->
    <ModalParam
      v-if="showModal && modalType === 'grupo'"
      :title="t('parameters.editGroup')"
      :submitText="t('modal.save')"
      @close="closeModal"
      @submit="editarGrupo"
    >
      <div class="form-group">
        <label>{{ t('table.name') }}</label>
        <input v-model="grupoEditando.name" />
      </div>

      <div class="form-group">
        <label>{{ t('parameters.assignedUsers') }}</label>

        <div
          v-if="usuariosAsignadosGrupo.length === 0"
          class="empty"
        >
          {{ t('parameters.groupUsers') }}
        </div>

        <div
          v-for="u in usuariosAsignadosGrupo"
          :key="u.id"
          class="assigned-user"
        >
          <span>{{ u.name }} {{ u.surnames }}</span>

          <button
            type="button"
            class="btn-danger"
            @click="quitarEstudianteDelGrupo(u.id)"
          >
            {{ t('parameters.removeUser') }}
          </button>
        </div>
      </div>
    </ModalParam>

    <!-- ===== Modal Eliminar Grupo ===== -->
    <ModalConfirm
      v-if="showModal && modalType === 'delete-grupo'"
      :title="t('parameters.deleteGroup')"
      :message="mensajeEliminarGrupo"
      @close="closeModal"
      @confirm="eliminarGrupo"
    />

  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useI18n } from 'vue-i18n'
import { storeToRefs } from 'pinia'

import ModalParam from '@/components/ModalParam.vue'
import ModalConfirm from '@/components/ModalConfirmParam.vue'

import { useUsersStore } from '@/stores/useUsersStore'
import { useGroupsStore } from '@/stores/useGroupsStore'
import { useStudentsStore } from '@/stores/useStudentsStore'

const { t } = useI18n()

// ===== STORES =====
const usersStore = useUsersStore()
const groupsStore = useGroupsStore()
const studentsStore = useStudentsStore()

// Reactividad correcta
const { groups } = storeToRefs(groupsStore)
const { students } = storeToRefs(studentsStore)

// ===== ESTADOS =====
const showModal = ref(false)
const modalType = ref(null)

const nuevoGrupo = ref({ name: '' })

const grupoSeleccionado = ref('')
const buscarUsuarioGrupo = ref('')
const estudiantesSeleccionados = ref([])
const errorAsignar = ref('')

const grupoEditando = ref(null)

// ===== COMPUTEDS =====
const usuariosAsignadosGrupo = computed(() => {
  if (!grupoEditando.value) return []
  return students.value.filter(est => est.group_id === grupoEditando.value.id)
})

const estudiantesParaAsignar = computed(() => {
  const q = buscarUsuarioGrupo.value.toLowerCase()
  return students.value.filter(u => {
    if (!q) return true
    return (
      u.name.toLowerCase().includes(q) ||
      u.surnames.toLowerCase().includes(q)
    )
  })
})

const mensajeEliminarGrupo = computed(() => {
  const count = grupoEditando.value?.students?.length ?? 0
  if (count > 0) {
    return `${t('modal.deleteConfirm', { name: grupoEditando.value?.name })} (${count} alumnos quedarán sin grupo)`
  }
  return t('modal.deleteConfirm', { name: grupoEditando.value?.name })
})

const grupoNombre = (groupId) => {
  return groups.value.find(g => g.id === groupId)?.name ?? ''
}

// ===== MÉTODOS =====

const crearGrupo = async () => {
  if (!nuevoGrupo.value.name) return

  try {
    await groupsStore.addGroup({
      name: nuevoGrupo.value.name
    })

    nuevoGrupo.value.name = ''
    await groupsStore.fetchGroups()
  } catch (err) {
    console.error('Error creando grupo:', err)
  }
}

const openEditGrupo = (g) => {
  grupoEditando.value = { ...g }
  modalType.value = 'grupo'
  showModal.value = true
}

const editarGrupo = async () => {
  try {
    await groupsStore.updateGroup(grupoEditando.value)
    await groupsStore.fetchGroups()
    await studentsStore.fetchStudents()
    closeModal()
  } catch (err) {
    console.error('Error editando grupo:', err)
  }
}

const openDeleteGrupo = (g) => {
  grupoEditando.value = g
  modalType.value = 'delete-grupo'
  showModal.value = true
}

const eliminarGrupo = async () => {
  try {
    await groupsStore.deleteGroup(grupoEditando.value.id)
    await groupsStore.fetchGroups()
    await studentsStore.fetchStudents()
    closeModal()
  } catch (err) {
    console.error('Error eliminando grupo:', err)
  }
}

const quitarEstudianteDelGrupo = async (studentId) => {
  try {
    const estudiante = students.value.find(
      est => est.id === studentId
    )

    if (!estudiante) return

    estudiante.group_id = null

    await studentsStore.updateStudent(estudiante)
    await studentsStore.fetchStudents()
    await groupsStore.fetchGroups()
  } catch (err) {
    console.error('Error quitando estudiante del grupo:', err)
  }
}

const asignarEstudiantes = async () => {
  errorAsignar.value = ''
  if (!grupoSeleccionado.value || estudiantesSeleccionados.value.length === 0) {
    errorAsignar.value = t('parameters.selectGroupAndStudents')
    return
  }

  const grupoActual = groups.value.find(g => g.id === grupoSeleccionado.value)
  if (!grupoActual) return

  // Traemos los estudiantes actuales del grupo
  const estudiantesExistentes = students.value
    .filter(est => est.group_id === grupoActual.id)
    .map(est => est.id)

  // Unimos los existentes con los seleccionados (evitando duplicados)
  const nuevosEstudiantes = Array.from(new Set([...estudiantesExistentes, ...estudiantesSeleccionados.value]))

  try {
    // Actualizamos cada estudiante nuevo
    for (const studentId of nuevosEstudiantes) {
      const estudiante = students.value.find(est => est.id === studentId)
      if (estudiante) {
        estudiante.group_id = grupoActual.id
        await studentsStore.updateStudent(estudiante)
      }
    }

    // Limpiamos selección
    estudiantesSeleccionados.value = []
    grupoSeleccionado.value = ''

    await studentsStore.fetchStudents()
    await groupsStore.fetchGroups()
  } catch (err) {
    console.error('Error asignando estudiantes:', err)
  }
}


const closeModal = () => {
  showModal.value = false
  modalType.value = null
}

// ===== CARGAR DATOS =====
onMounted(async () => {
  await usersStore.fetchUsuarios()
  await groupsStore.fetchGroups()
  await studentsStore.fetchStudents()
})
</script>


<style scoped>
.tab-section {
  width: 100%;
  max-width: 100%;
  min-width: 0;
  box-sizing: border-box;
}

/* ===== Grupos en columnas ===== */
.grupos-grid {
  display: grid;
  grid-template-columns: 1fr 1.2fr 1fr;
  gap: 2rem;
  width: 100%;
  max-width: 100%;
  min-width: 0;
}

.col {
  background: white;
  padding: 1.5rem;
  border-radius: 12px;
  min-width: 0;
  box-sizing: border-box;
  overflow: hidden;
}

.col input,
.col select {
  width: 100%;
  max-width: 100%;
  box-sizing: border-box;
}

.group-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  padding: .6rem 0;
  border-bottom: 1px solid #e0e0e0;
}

.group-row span {
  min-width: 0;
  overflow-wrap: anywhere;
}

.assigned-user {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  flex-wrap: wrap;
  padding: .4rem 0;
  border-bottom: 1px solid #e0e0e0;
}

.assigned-user span {
  min-width: 0;
  overflow-wrap: anywhere;
}

.checkbox-list {
  border: 1px solid #ccc;
  border-radius: 6px;
  max-height: 150px;
  overflow-y: auto;
  padding: 0.5rem;
  margin-top: 0.3rem;
}

.checkbox-item {
  display: flex;
  align-items: center;
  margin-bottom: 0.3rem;
}

.checkbox-item input[type="checkbox"] {
  margin-right: 0.5rem;
}

.actions {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  justify-content: flex-end;
}

/* Responsive */
@media (max-width: 1100px) {
  .grupos-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 640px) {
  .col {
    padding: 1rem;
  }

  .actions,
  .group-row .actions {
    width: 100%;
    justify-content: flex-start;
  }

  .btn-primary,
  .btn-danger {
    width: 100%;
  }
}

.student-group-tag {
  display: inline-block;
  margin-left: 0.4rem;
  padding: 0.1rem 0.4rem;
  border-radius: 10px;
  font-size: 0.68rem;
  font-weight: 600;
  background: #e0f2fe;
  color: #0369a1;
  vertical-align: middle;
}

.error-inline {
  font-size: 0.82rem;
  color: #d32f2f;
  margin: 0.3rem 0 0.5rem;
}

/* Botones */
.btn-primary {
  padding: 0.6rem 1.2rem;
  background-color: #164e63;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}

.btn-danger {
  padding: 0.6rem 1.2rem;
  background-color: #d32f2f;
  color: white;
  border: none;
  border-radius: 6px;
  cursor: pointer;
}
</style>
