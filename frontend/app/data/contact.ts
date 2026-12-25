export interface BreadcrumbItem {
  label: string
  to?: string
}

export interface ContactBox {
  icon: string
  type: 'phones' | 'address' | 'email' | 'text'
  phones?: { label: string, href: string }[]
  address?: string
  lines?: { label: string, href?: string, text: string }[]
  text?: string
}

/** Shared contact boxes from master about.html / contact.html */
export const contactBoxes: ContactBox[] = [
  {
    icon: 'icon-phone',
    type: 'phones',
    phones: [
      { label: '+91-9672155556', href: 'tel:+919672155556' }
    ]
  },
  {
    icon: 'icon-location-1',
    type: 'address',
    address: 'Jhunjhunu, Rajasthan, India'
  },
  {
    icon: 'icon-message',
    type: 'email',
    lines: [
      {
        label: 'Email - ',
        text: 'balajievents19@gmail.com',
        href: 'mailto:balajievents19@gmail.com'
      },
      {
        label: 'Website - ',
        text: 'www.balajiroyalevents.com',
        href: '/'
      }
    ]
  }
]

export const contactInfoHeading = {
  title: 'Contact Us',
  info: 'All the information you will need is listed below, just click on the page you want to view and that\'s it.'
} as const

export const contactPageHeader = {
  title: 'Wedding Enquiry & Contact in Jhunjhunu'
} as const

export const contactBreadcrumbs: BreadcrumbItem[] = [
  { label: 'Home', to: '/' },
  { label: 'Contact us' }
]
