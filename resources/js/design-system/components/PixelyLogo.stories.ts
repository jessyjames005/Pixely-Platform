import type { Meta, StoryObj } from '@storybook/vue3'
import PixelyLogo from './PixelyLogo.vue'

const meta: Meta<typeof PixelyLogo> = {
  title: 'Design System / PixelyLogo',
  component: PixelyLogo,
  tags: ['autodocs'],
  argTypes: {
    variant: {
      control: { type: 'select' },
      options: ['color', 'dark-background', 'white', 'monochrome'],
    },
    size: { control: 'text' },
  },
}

export default meta
type Story = StoryObj<typeof PixelyLogo>

export const Color: Story = {
  args: {
    variant: 'color',
    size: '180',
  },
}

export const DarkBackground: Story = {
  render: () => ({
    components: { PixelyLogo },
    template: `
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyLogo variant="dark-background" size="180" />
      </div>
    `,
  }),
}

export const White: Story = {
  render: () => ({
    components: { PixelyLogo },
    template: `
      <div style="background-color: #101B3A; padding: 2rem; border-radius: 8px;">
        <PixelyLogo variant="white" size="180" />
      </div>
    `,
  }),
}

export const Monochrome: Story = {
  args: {
    variant: 'monochrome',
    size: '180',
  },
}
