import type { Meta, StoryObj } from '@storybook/vue3'
import PixelyWordmark from './PixelyWordmark.vue'

const meta: Meta<typeof PixelyWordmark> = {
  title: 'Design System / PixelyWordmark',
  component: PixelyWordmark,
  tags: ['autodocs'],
  argTypes: {
    variant: {
      control: { type: 'select' },
      options: ['navy', 'white', 'auto'],
    },
    size: { control: 'text' },
  },
}

export default meta
type Story = StoryObj<typeof PixelyWordmark>

export const Navy: Story = {
  args: {
    variant: 'navy',
    size: '28px',
  },
}

export const White: Story = {
  render: () => ({
    components: { PixelyWordmark },
    template: `
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyWordmark variant="white" size="28px" />
      </div>
    `,
  }),
}

export const AutoTheme: Story = {
  args: {
    variant: 'auto',
    size: '28px',
  },
}
