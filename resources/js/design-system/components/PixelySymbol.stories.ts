import type { Meta, StoryObj } from '@storybook/vue3'
import PixelySymbol from './PixelySymbol.vue'

const meta: Meta<typeof PixelySymbol> = {
  title: 'Design System / PixelySymbol',
  component: PixelySymbol,
  tags: ['autodocs'],
  argTypes: {
    variant: {
      control: { type: 'select' },
      options: ['color', 'white', 'monochrome'],
    },
    size: { control: 'text' },
  },
}

export default meta
type Story = StoryObj<typeof PixelySymbol>

export const Color: Story = {
  args: {
    variant: 'color',
    size: '48',
  },
}

export const White: Story = {
  render: () => ({
    components: { PixelySymbol },
    template: `
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelySymbol variant="white" size="48" />
      </div>
    `,
  }),
}

export const Monochrome: Story = {
  args: {
    variant: 'monochrome',
    size: '48',
  },
}
