/**
 * Storybook Stories for PixelyPublicHeader component.
 * 
 * Demonstrates various configurations of the public extension header including
 * brand logos, navigation links, search input, language indicator, and user account states.
 */
import type { Meta, StoryObj } from '@storybook/vue3'
import PixelyPublicHeader from './PixelyPublicHeader.vue'

const meta: Meta<typeof PixelyPublicHeader> = {
  title: 'Design System / Components / PixelyPublicHeader',
  component: PixelyPublicHeader,
  tags: ['autodocs'],
  argTypes: {
    extensionAccent: { control: 'color' },
    isAuthenticated: { control: 'boolean' },
    showSearch: { control: 'boolean' },
    userLoading: { control: 'boolean' },
  },
}

export default meta
type Story = StoryObj<typeof PixelyPublicHeader>

export const Default: Story = {
  args: {
    extensionName: 'Cinema',
    extensionAccent: '#032541',
    showSearch: true,
    searchPlaceholder: 'Rechercher des films...',
    language: 'FR',
    isAuthenticated: false,
    navLinks: [
      { label: 'Accueil', to: '/', active: true },
      { label: 'Films', to: '/movies' },
      { label: 'Acteurs', to: '/cast' },
      { label: 'Séries', to: '/series' },
    ],
  },
}

export const AuthenticatedUser: Story = {
  args: {
    extensionName: 'Music',
    extensionAccent: '#168A58',
    showSearch: true,
    searchPlaceholder: 'Rechercher des artistes ou morceaux...',
    language: 'EN',
    isAuthenticated: true,
    userName: 'Jean Dupont',
    userEmail: 'jean.dupont@pixely.test',
    navLinks: [
      { label: 'Discover', to: '/', active: true },
      { label: 'Library', to: '/library' },
      { label: 'Playlists', to: '/playlists' },
    ],
  },
}

export const UserLoading: Story = {
  args: {
    extensionName: 'Gallery',
    extensionAccent: '#7c3aed',
    showSearch: false,
    isAuthenticated: true,
    userLoading: true,
    userName: '',
    userEmail: '',
    navLinks: [
      { label: 'Explore', to: '/', active: true },
      { label: 'Albums', to: '/albums' },
    ],
  },
}

export const WithoutSearch: Story = {
  args: {
    extensionName: 'Store',
    extensionAccent: '#b76e00',
    showSearch: false,
    isAuthenticated: false,
    navLinks: [
      { label: 'Catalog', to: '/', active: true },
      { label: 'Cart', to: '/cart' },
      { label: 'Orders', to: '/orders' },
    ],
  },
}
