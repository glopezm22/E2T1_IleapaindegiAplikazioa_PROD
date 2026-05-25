import { describe, it, expect, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import ModalVerCliente from '@/components/ModalVerCliente.vue'

const clienteEjemplo = {
  id: 1,
  name: 'Ana',
  surnames: 'García',
  email: 'ana@test.com',
  telephone: '612345678',
  observations: 'Cliente frecuente'
}

describe('ModalVerCliente', () => {
  it('renderiza el nombre del cliente en el título', () => {
    const wrapper = mount(ModalVerCliente, {
      props: { cliente: clienteEjemplo }
    })
    expect(wrapper.text()).toContain('Ana')
    expect(wrapper.text()).toContain('García')
  })

  it('emite "cerrar" al hacer clic en el botón X', async () => {
    const wrapper = mount(ModalVerCliente, {
      props: { cliente: clienteEjemplo }
    })
    await wrapper.find('.modal-close-btn').trigger('click')
    expect(wrapper.emitted('cerrar')).toBeTruthy()
    expect(wrapper.emitted('cerrar')).toHaveLength(1)
  })

  it('emite "cerrar" al hacer clic en el botón Cancelar', async () => {
    const wrapper = mount(ModalVerCliente, {
      props: { cliente: clienteEjemplo }
    })
    await wrapper.find('.btn-modal-cancel').trigger('click')
    expect(wrapper.emitted('cerrar')).toBeTruthy()
  })

  it('carga los datos del cliente en el formulario', () => {
    const wrapper = mount(ModalVerCliente, {
      props: { cliente: clienteEjemplo }
    })
    const inputs = wrapper.findAll('.field-input')
    const values = inputs.map(i => i.element.value)
    expect(values).toContain('Ana')
    expect(values).toContain('García')
    expect(values).toContain('ana@test.com')
  })

  it('emite "guardar" con los datos actualizados al guardar', async () => {
    const wrapper = mount(ModalVerCliente, {
      props: { cliente: clienteEjemplo }
    })
    await wrapper.find('.btn-modal-save').trigger('click')
    const emitido = wrapper.emitted('guardar')
    expect(emitido).toBeTruthy()
    expect(emitido[0][0]).toMatchObject({
      id: 1,
      name: 'Ana',
      email: 'ana@test.com'
    })
  })

  it('muestra error de validación con email inválido', async () => {
    const wrapper = mount(ModalVerCliente, {
      props: { cliente: { ...clienteEjemplo, email: '' } }
    })
    const emailInput = wrapper.findAll('.field-input')[2]
    await emailInput.setValue('email-invalido')
    await wrapper.find('.btn-modal-save').trigger('click')
    expect(wrapper.find('.error-text').exists()).toBe(true)
  })

  it('actualiza el formulario cuando cambia el cliente prop', async () => {
    const wrapper = mount(ModalVerCliente, {
      props: { cliente: clienteEjemplo }
    })
    const nuevoCliente = { ...clienteEjemplo, name: 'Carlos', email: 'carlos@test.com' }
    await wrapper.setProps({ cliente: nuevoCliente })
    const inputs = wrapper.findAll('.field-input')
    const values = inputs.map(i => i.element.value)
    expect(values).toContain('Carlos')
    expect(values).toContain('carlos@test.com')
  })
})
