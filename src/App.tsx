import { MouseProvider } from './context/MouseContext'
import { ProductModalProvider } from './context/ProductModalContext'
import DiamondFogBackground from './components/DiamondFogBackground'
import IntroSplash from './components/IntroSplash'
import ScrollProgress from './components/ScrollProgress'
import CursorGlow from './components/CursorGlow'
import PromoStrip from './components/PromoStrip'
import Navbar from './components/Navbar'
import Hero from './components/Hero'
import Marquee from './components/Marquee'
import Showcase3D from './components/Showcase3D'
import ProductGallery from './components/ProductGallery'
import SectionWave from './components/SectionWave'
import Lookbook from './components/Lookbook'
import Features from './components/Features'
import Testimonials from './components/Testimonials'
import Contact from './components/Contact'
import Footer from './components/Footer'
import ProductModal from './components/ProductModal'

export default function App() {
  return (
    <MouseProvider>
      <ProductModalProvider>
        <IntroSplash />
        <ScrollProgress />
        <CursorGlow />
        <DiamondFogBackground />
        <div className="relative z-10">
          <PromoStrip />
          <Navbar />
          <main>
            <Hero />
            <Marquee />
            <Showcase3D />
            <SectionWave />
            <ProductGallery />
            <Lookbook />
            <SectionWave flip />
            <Features />
            <Testimonials />
            <Contact />
          </main>
          <Footer />
        </div>
        <ProductModal />
      </ProductModalProvider>
    </MouseProvider>
  )
}
