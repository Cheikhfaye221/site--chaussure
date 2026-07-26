import type { Metadata } from "next";
import CheckoutContent from "@/components/CheckoutContent";

export const metadata: Metadata = {
  title: "Commande — TerangaStep",
  description: "Finalisez votre commande TerangaStep en toute simplicité.",
};

export default function CheckoutPage() {
  return <CheckoutContent />;
}
