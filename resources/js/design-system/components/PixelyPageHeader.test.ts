import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import PixelyPageHeader from './PixelyPageHeader.vue'

describe('PixelyPageHeader.vue', () => {
  it('renders title and subtitle correctly', () => {
    const wrapper = mount(PixelyPageHeader, {
      props: {
        title: 'Users Administration',
        subtitle: 'Manage user accounts and roles',
      },
    })

    expect(wrapper.text()).toContain('Users Administration')
    expect(wrapper.text()).toContain('Manage user accounts and roles')
  })

  it('renders breadcrumbs when provided', () => {
    const wrapper = mount(PixelyPageHeader, {
      props: {
        title: 'Dashboard',
        breadcrumbs: [
          { title: 'Home', to: '/' },
          { title: 'Admin' },
        ],
      },
    })

    expect(wrapper.text()).toContain('Home')
    expect(wrapper.text()).toContain('Admin')
  })
})
