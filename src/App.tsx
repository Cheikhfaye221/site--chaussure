import Navbar from './components/Navbar'
import Hero from './components/Hero'
import ProductGallery from './components/ProductGallery'
import Features from './components/Features'
import Contact from './components/Contact'
import Footer from './components/Footer'

export default function App() {
  return (
    <div className="relative">
      <Navbar />
      <main>
        <Hero />
        <ProductGallery />
        <Features />
        <Contact />
      </main>
      <Footer />
    </div>
  )
}
