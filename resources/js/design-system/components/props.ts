/** Supported public props for the reusable Pixely card components. */
export interface PixelyCardProps {
  title?: string
  subtitle?: string
  heading?: string
  description?: string
  accent?: 'core' | 'extension' | 'custom' | 'none'
  extension?: 'movies' | 'music' | 'gallery' | 'mediaConverter' | 'blog' | 'store'
  customAccent?: string
}

export interface PixelyStatCardProps {
  label: string
  value: string | number
  icon?: string
  iconColor?: string
  iconBackground?: string
  trend?: string
  trendDirection?: 'up' | 'down' | 'flat'
  hint?: string
}

export interface PixelyPageHeaderProps {
  title?: string
  subtitle?: string
  icon?: string
  actionLabel?: string
  showAction?: boolean
  breadcrumbs?: Array<{ title: string; to?: string }>
}
