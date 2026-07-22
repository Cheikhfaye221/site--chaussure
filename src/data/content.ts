export interface Testimonial {
  id: string
  name: string
  city: string
  text: string
  rating: number
  avatar: string
}

export const testimonials: Testimonial[] = [
  {
    id: '1',
    name: 'Aminata D.',
    city: 'Paris',
    text: 'Des chaussures magnifiques et un site incroyable ! La qualité est au rendez-vous, je recommande à 100%.',
    rating: 5,
    avatar: 'https://images.unsplash.com/photo-1494790108377-be9c29b29330?w=100&q=80&auto=format&fit=crop',
  },
  {
    id: '2',
    name: 'Karim B.',
    city: 'Lyon',
    text: 'Livraison ultra rapide et le conseil WhatsApp est top. Mes Air Nova sont parfaites !',
    rating: 5,
    avatar: 'https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?w=100&q=80&auto=format&fit=crop',
  },
  {
    id: '3',
    name: 'Sophie M.',
    city: 'Marseille',
    text: 'Le site en 3D est une expérience unique. On voit vraiment la qualité avant d\'acheter.',
    rating: 5,
    avatar: 'https://images.unsplash.com/photo-1438761681033-6461ffad8d80?w=100&q=80&auto=format&fit=crop',
  },
  {
    id: '4',
    name: 'Thomas L.',
    city: 'Bordeaux',
    text: 'Meilleur shop de sneakers que j\'ai trouvé. Le rapport qualité-prix est imbattable.',
    rating: 5,
    avatar: 'https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?w=100&q=80&auto=format&fit=crop',
  },
]

export const lookbookImages = [
  {
    id: 'lb1',
    src: 'https://images.unsplash.com/photo-1556906781-281a1ef3e269?w=600&q=80&auto=format&fit=crop',
    caption: 'Street Style',
  },
  {
    id: 'lb2',
    src: 'https://images.unsplash.com/photo-1515959109357-776e9e237d75?w=600&q=80&auto=format&fit=crop',
    caption: 'Urban Vibes',
  },
  {
    id: 'lb3',
    src: 'https://images.unsplash.com/photo-1460353581641-37baddab0fa2?w=600&q=80&auto=format&fit=crop',
    caption: 'Color Pop',
  },
  {
    id: 'lb4',
    src: 'https://images.unsplash.com/photo-1600185365483-26d7a4cc7519?w=600&q=80&auto=format&fit=crop',
    caption: 'Classic White',
  },
  {
    id: 'lb5',
    src: 'https://images.unsplash.com/photo-1606107557195-0a42c7046dbb?w=600&q=80&auto=format&fit=crop',
    caption: 'Neon Energy',
  },
  {
    id: 'lb6',
    src: 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=600&q=80&auto=format&fit=crop',
    caption: 'Fire Red',
  },
]

export const promoConfig = {
  active: true,
  text: '🔥 -20% sur toute la collection — Code : SNEAK20',
  endDate: '2026-08-31',
}
