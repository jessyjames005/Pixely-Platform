import type { Meta, StoryObj } from '@storybook/vue3'
import PixelyWordmark from './PixelyWordmark.vue'

const meta: Meta<typeof PixelyWordmark> = {
  title: 'Design System / PixelyWordmark',
  component: PixelyWordmark,
  tags: ['autodocs'],
}

export default meta
type Story = StoryObj<typeof PixelyWordmark>

export const Default: Story = {
  render: () => ({
    components: { PixelyWordmark },
    template: `
      <div style="font-size: 24px;">
        <PixelyWordmark /> (Administration Navigation Header)
      </div>
    `,
  }),
}
