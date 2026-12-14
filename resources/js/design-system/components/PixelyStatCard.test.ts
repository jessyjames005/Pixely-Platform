import { describe, expect, it } from 'vitest'
import { mount } from '@vue/test-utils'
import PixelyStatCard from './PixelyStatCard.vue'

describe('PixelyStatCard.vue', () => {
  const globalStubs = {
    global: {
      stubs: {
        VCard: { template: '<div class="v-card"><slot /></div>' },
        VAvatar: { template: '<div class="v-avatar"><slot /></div>' },
        VIcon: { template: '<i class="v-icon"><slot /></i>' },
        VChip: { template: '<span class="v-chip"><slot /></span>' },
      },
    },
  }

  it('renders label and value correctly', () => {
    const wrapper = mount(PixelyStatCard, {
      ...globalStubs,
      props: {
        label: 'Total Users',
        value: '12,450',
      },
    })

    expect(wrapper.text()).toContain('Total Users')
    expect(wrapper.text()).toContain('12,450')
  })

  it('renders trend badge when trend is provided', () => {
    const wrapper = mount(PixelyStatCard, {
      ...globalStubs,
      props: {
        label: 'Revenue',
        value: '$45,200',
        trend: '+15.4%',
        trendDirection: 'up',
      },
    })

    expect(wrapper.text()).toContain('+15.4%')
  })
})
