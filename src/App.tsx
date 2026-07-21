import { MouseProvider } from './context/MouseContext'
import DiamondFogBackground from './components/DiamondFogBackground'
import Navbar from './components/Navbar'
import Hero from './components/Hero'
import ProductGallery from './components/ProductGallery'
import Features from './components/Features'
import Contact from './components/Contact'
import Footer from './components/Footer'

export default function App() {
  return (
    <MouseProvider>
      <DiamondFogBackground />
      <div className="relative z-10">
        <Navbar />
        <main>
          <Hero />
          <ProductGallery />
          <Features />
          <Contact />
        </main>
        <Footer />
      </div>
    </MouseProvider>
  )
}
