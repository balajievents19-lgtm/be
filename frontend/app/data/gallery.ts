export interface BreadcrumbItem {
  label: string
  to?: string
}

export const galleryPageHeader = {
  title: 'Wedding and Event Gallery in Jhunjhunu'
} as const

export const galleryBreadcrumbs: BreadcrumbItem[] = [
  { label: 'Home', to: '/' },
  { label: 'Gallery' }
]
