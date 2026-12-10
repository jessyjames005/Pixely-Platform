/** Supported public props for the reusable Pixely card components. */
export interface PixelyCardProps {
  title?: string
  subtitle?: string
  heading?: string
  description?: string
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
