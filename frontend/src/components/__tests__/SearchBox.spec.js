import { describe, it, expect } from 'vitest'
import { mount } from '@vue/test-utils'
import SearchBox from '../SearchBox.vue'

describe('SearchBox', () => {
  it('emite update:modelValue al escribir en el buscador', async () => {
    const wrapper = mount(SearchBox, {
      props: { modelValue: '' },
    })
    const input = wrapper.find('input')
    await input.setValue('Leche')
    expect(wrapper.emitted('update:modelValue')).toBeTruthy()
    expect(wrapper.emitted('update:modelValue')[0]).toEqual(['Leche'])
  })
})
