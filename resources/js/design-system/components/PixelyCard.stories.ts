import type { Meta, StoryObj } from '@storybook/vue3'
import PixelyCard from './PixelyCard.vue'

const meta: Meta<typeof PixelyCard> = {
  title: 'Design System / PixelyCard',
  component: PixelyCard,
  tags: ['autodocs'],
  argTypes: {
    accent: {
      control: 'select',
      options: ['none', 'core', 'extension', 'custom'],
    },
    extension: {
      control: 'select',
      options: ['movies', 'music', 'gallery', 'mediaConverter', 'blog', 'store'],
    },
  },
}

export default meta
type Story = StoryObj<typeof PixelyCard>

export const Default: Story = {
  args: {
    title: 'Card Title',
    subtitle: 'Subtitle text',
    heading: 'Section Header',
    description: 'This is a standard Pixely design system card.',
  },
  render: (args) => ({
    components: { PixelyCard },
    setup() {
      return { args }
    },
    template: `
      <PixelyCard v-bind="args">
        <p class="text-body-2 text-medium-emphasis">Card body content goes here. Use this container to group related information.</p>
      </PixelyCard>
    `,
  }),
}

export const CoreAccent: Story = {
  args: {
    title: 'Core Accent Card',
    subtitle: 'Signature SaaS gradient header',
    accent: 'core',
  },
  render: (args) => ({
    components: { PixelyCard },
    setup() {
      return { args }
    },
    template: `
      <PixelyCard v-bind="args">
        <p class="text-body-2 text-medium-emphasis">This card features the core platform top gradient accent and subtle radial corner glow.</p>
      </PixelyCard>
    `,
  }),
}

export const ExtensionAccent: Story = {
  args: {
    title: 'Movies Extension Card',
    subtitle: 'Domain-specific extension branding',
    accent: 'extension',
    extension: 'movies',
  },
  render: (args) => ({
    components: { PixelyCard },
    setup() {
      return { args }
    },
    template: `
      <PixelyCard v-bind="args">
        <p class="text-body-2 text-medium-emphasis">This card inherits its gradient accent from centralized extension tokens for Movies.</p>
      </PixelyCard>
    `,
  }),
}
