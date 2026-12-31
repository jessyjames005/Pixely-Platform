import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import PixelyPageHeader from './PixelyPageHeader.vue'

describe('PixelyPageHeader.vue', () => {
  const globalStubs = {
    global: {
      stubs: {
        VBreadcrumbs: {
          props: ['items'],
          template: '<nav class="v-breadcrumbs"><span v-for="item in items">{{ item.title }}</span><slot /></nav>',
        },
        VBtn: { template: '<button class="v-btn"><slot /></button>' },
        VIcon: { template: '<i class="v-icon"><slot /></i>' },
        VSpacer: { template: '<div class="v-spacer"></div>' },
        VAvatar: { template: '<div class="v-avatar"><slot /></div>' },
      },
    },
  }

  it('renders title and subtitle correctly', () => {
    const wrapper = mount(PixelyPageHeader, {
      ...globalStubs,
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
      ...globalStubs,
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
