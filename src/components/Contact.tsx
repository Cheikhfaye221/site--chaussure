import { memo } from 'react'
import { motion } from 'framer-motion'
import { brandConfig } from '../data/products'

function Contact() {
  const { contact } = brandConfig

  return (
    <section id="contact" className="relative py-28 px-6 section-content">
      <div className="relative max-w-4xl mx-auto text-center">
        <motion.div
          initial={{ opacity: 0, y: 24 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
        >
          <p className="text-violet text-sm uppercase tracking-[0.3em] mb-4 font-medium">Contact</p>
          <h2 className="font-display text-6xl md:text-7xl tracking-wide mb-6 text-ink">
            PRÊT À <span className="gradient-text">COMMANDER</span> ?
          </h2>
          <p className="text-ink-muted text-lg mb-12 max-w-lg mx-auto">
            Contactez-nous directement pour passer commande ou poser vos questions. Réponse garantie en moins d'une heure.
          </p>

          <div className="flex flex-wrap justify-center gap-4 mb-14">
            <a
              href={`https://wa.me/${contact.whatsapp}?text=Bonjour, je souhaite découvrir vos chaussures !`}
              target="_blank"
              rel="noopener noreferrer"
              className="inline-flex items-center gap-3 px-8 py-4 bg-[#25D366] text-white font-semibold rounded-full hover:scale-105 transition-transform duration-300"
            >
              <svg className="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z" />
              </svg>
              WhatsApp
            </a>
            <a
              href={`mailto:${contact.email}`}
              className="inline-flex items-center gap-3 px-8 py-4 glass text-ink font-medium rounded-full hover:bg-white/90 transition-all duration-300"
            >
              ✉️ {contact.email}
            </a>
            <a
              href={`tel:${contact.phone.replace(/\s/g, '')}`}
              className="inline-flex items-center gap-3 px-8 py-4 glass text-ink font-medium rounded-full hover:bg-white/90 transition-all duration-300"
            >
              📞 {contact.phone}
            </a>
          </div>

          <div className="glass rounded-2xl p-8 max-w-md mx-auto glow-violet">
            <p className="text-ink-muted text-sm mb-2">Suivez-nous</p>
            <a
              href={`https://instagram.com/${contact.instagram.replace('@', '')}`}
              target="_blank"
              rel="noopener noreferrer"
              className="font-display text-3xl gradient-text hover:opacity-80 transition-opacity"
            >
              {contact.instagram}
            </a>
          </div>
        </motion.div>
      </div>
    </section>
  )
}

export default memo(Contact)
