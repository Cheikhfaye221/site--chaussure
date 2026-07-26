import { type ClassValue, clsx } from "clsx";
import { twMerge } from "tailwind-merge";

/**
 * Fusionne intelligemment des classes Tailwind (évite les conflits d'utilitaires).
 */
export function cn(...inputs: ClassValue[]) {
  return twMerge(clsx(inputs));
}

/**
 * Formate un nombre en Francs CFA (FCFA), séparateurs d'espaces, sans décimales.
 * Ex: formatFCFA(45000) -> "45 000 FCFA"
 */
export function formatFCFA(amount: number): string {
  const formatted = new Intl.NumberFormat("fr-FR", {
    maximumFractionDigits: 0,
  }).format(amount);
  return `${formatted} FCFA`;
}

/**
 * Découpe une chaîne en mots pour les animations "reveal" mot par mot.
 */
export function splitWords(text: string): string[] {
  return text.split(" ");
}

/**
 * Découpe une chaîne en lettres pour les animations "reveal" lettre par lettre.
 */
export function splitLetters(text: string): string[] {
  return text.split("");
}
