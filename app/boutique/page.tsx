import { Suspense } from "react";
import type { Metadata } from "next";
import BoutiqueContent from "@/components/BoutiqueContent";

export const metadata: Metadata = {
  title: "Boutique — TerangaStep",
  description:
    "Découvrez toute la collection TerangaStep : chaussures homme, femme, enfant et sport, livrées partout au Sénégal.",
};

export default function BoutiquePage() {
  return (
    <Suspense fallback={null}>
      <BoutiqueContent />
    </Suspense>
  );
}
