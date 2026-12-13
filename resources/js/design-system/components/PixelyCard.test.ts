import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import PixelyCard from './PixelyCard.vue'

describe('PixelyCard.vue', () => {
  it('renders title, subtitle, and description correctly', () => {
    const wrapper = mount(PixelyCard, {
      props: {
        title: 'Test Title',
        subtitle: 'Test Subtitle',
        description: 'Test Description',
        heading: 'Test Heading',
      },
    })

    expect(wrapper.text()).toContain('Test Title')
    expect(wrapper.text()).toContain('Test Subtitle')
    expect(wrapper.text()).toContain('Test Description')
    expect(wrapper.text()).toContain('Test Heading')
  })

  it('renders core accent bar when accent="core"', () => {
    const wrapper = mount(PixelyCard, {
      props: {
        accent: 'core',
        title: 'Core Card',
      },
    })

    const accentDiv = wrapper.find('.pixely-card__accent')
    expect(accentDiv.exists()).toBe(true)
    expect(accentDiv.attributes('style')).toContain('linear-gradient')
  })

  it('renders extension accent bar when accent="extension"', () => {
    const wrapper = mount(PixelyCard, {
      props: {
        accent: 'extension',
        extension: 'movies',
        title: 'Movie Card',
      },
    })

    const accentDiv = wrapper.find('.pixely-card__accent')
    expect(accentDiv.exists()).toBe(true)
  })

  it('does not render accent bar when accent="none"', () => {
    const wrapper = mount(PixelyCard, {
      props: {
        accent: 'none',
        title: 'Plain Card',
      },
    })

    const accentDiv = wrapper.find('.pixely-card__accent')
    expect(accentDiv.exists()).toBe(false)
  })
})
