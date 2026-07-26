import type { Metadata } from "next";
import { Space_Grotesk, Inter } from "next/font/google";
import "./globals.css";
import Header from "@/components/Header";
import Footer from "@/components/Footer";
import CartDrawer from "@/components/CartDrawer";
import CartHydration from "@/components/CartHydration";
import CustomCursor from "@/components/ui/CustomCursor";
import Preloader from "@/components/ui/Preloader";
import PageTransition from "@/components/ui/PageTransition";

const spaceGrotesk = Space_Grotesk({
  subsets: ["latin"],
  weight: ["500", "600", "700"],
  variable: "--font-display",
  display: "swap",
});

const inter = Inter({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
  variable: "--font-body",
  display: "swap",
});

export const metadata: Metadata = {
  title: "TerangaStep — Chaussures premium au Sénégal",
  description:
    "TerangaStep, la boutique en ligne de chaussures haut de gamme au Sénégal. Livraison rapide à Dakar et dans toutes les régions, paiement Wave, Orange Money ou à la livraison.",
  keywords: [
    "chaussures Sénégal",
    "sneakers Dakar",
    "boutique chaussures en ligne",
    "TerangaStep",
  ],
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="fr" className={`${spaceGrotesk.variable} ${inter.variable}`}>
      <body className="font-body antialiased">
        <Preloader />
        <CustomCursor />
        <CartHydration />
        <Header />
        <CartDrawer />
        <main className="min-h-screen">
          <PageTransition>{children}</PageTransition>
        </main>
        <Footer />
      </body>
    </html>
  );
}
