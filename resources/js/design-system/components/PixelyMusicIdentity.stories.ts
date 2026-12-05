import type { Meta, StoryObj } from '@storybook/vue3'
import PixelySymbol from './PixelySymbol.vue'

const meta: Meta = {
  title: 'Design System / Pixely Music Hybrid Identity',
  tags: ['autodocs'],
}

export default meta

export const HybridIdentity: StoryObj = {
  render: () => ({
    components: { PixelySymbol },
    template: `
      <div style="display: flex; align-items: center; gap: 1rem; padding: 2rem; background: #ffffff; border-radius: 12px; border: 1px solid #e5e7eb;">
        <div style="width: 48px; height: 48px; border-radius: 12px; background: #7029E8; display: grid; place-items: center;">
          <PixelySymbol variant="white" size="26" alt="Pixely P" />
        </div>
        <div>
          <div style="font-size: 1.25rem; font-weight: 800; color: #111827;">Pixely <span style="color: #7029E8;">Music</span></div>
          <div style="font-size: 0.8125rem; color: #6b7280;">Extension Brand Identity (Pixely Violet Accent)</div>
        </div>
      </div>
    `,
  }),
}
