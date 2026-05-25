import { describe, it, expect, vi, beforeEach } from 'vitest'
import { mount, flushPromises } from '@vue/test-utils'
import PortfolioView from '@/views/PortfolioView.vue'
import * as api from '@/services/api'

// Mocks de componentes hijos para aislar el test
vi.mock('@/components/PortfolioCompare.vue', () => ({
  default: { template: '<div class="mock-compare"></div>' }
}))
vi.mock('@/components/PortfolioUploadModal.vue', () => ({
  default: { template: '<div class="mock-upload"></div>' }
}))
vi.mock('@/components/ModalConfirmacion.vue', () => ({
  default: { template: '<div class="mock-confirm"></div>', props: ['mostrar', 'mensaje'] }
}))

const entradasMock = [
  {
    id: 1,
    student_id: 1,
    type: 'corte',
    title: 'Corte bob',
    description: null,
    created_at: '2026-05-18T10:00:00Z',
    photos: [],
    student: { id: 1, name: 'Ana', surnames: 'García' }
  },
  {
    id: 2,
    student_id: 2,
    type: 'color',
    title: 'Tinte rubio',
    description: 'Tinte completo',
    created_at: '2026-05-17T10:00:00Z',
    photos: [],
    student: { id: 2, name: 'Carlos', surnames: 'López' }
  }
]

describe('PortfolioView', () => {
  beforeEach(() => {
    vi.spyOn(api, 'getPortfolioEntries').mockResolvedValue(entradasMock)
    vi.spyOn(api, 'getStudents').mockResolvedValue([
      { id: 1, name: 'Ana', surnames: 'García' },
      { id: 2, name: 'Carlos', surnames: 'López' }
    ])
  })

  it('carga y muestra las entradas del portfolio', async () => {
    const wrapper = mount(PortfolioView)
    await flushPromises()
    expect(wrapper.findAll('.portfolio-card')).toHaveLength(2)
  })

  it('muestra el título de la sección', async () => {
    const wrapper = mount(PortfolioView)
    await flushPromises()
    expect(wrapper.text()).toContain('portfolio.title')
  })

  it('muestra "sin entradas" cuando el portfolio está vacío', async () => {
    vi.spyOn(api, 'getPortfolioEntries').mockResolvedValue([])
    const wrapper = mount(PortfolioView)
    await flushPromises()
    expect(wrapper.find('.empty-state').exists()).toBe(true)
  })

  it('abre el modal de subida al hacer clic en el botón', async () => {
    const wrapper = mount(PortfolioView)
    await flushPromises()
    expect(wrapper.find('.mock-upload').exists()).toBe(false)
    await wrapper.find('.btn-add').trigger('click')
    expect(wrapper.find('.mock-upload').exists()).toBe(true)
  })

  it('llama a getPortfolioEntries con filtro de estudiante', async () => {
    const wrapper = mount(PortfolioView)
    await flushPromises()
    const spy = vi.spyOn(api, 'getPortfolioEntries').mockResolvedValue([entradasMock[0]])

    const select = wrapper.find('.filter-select')
    await select.setValue('1')
    await flushPromises()

    expect(spy).toHaveBeenCalledWith(expect.objectContaining({ student_id: '1' }))
  })
})
