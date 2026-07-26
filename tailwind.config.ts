import type { Config } from "tailwindcss";

const config: Config = {
  darkMode: "class",
  content: [
    "./app/**/*.{ts,tsx}",
    "./components/**/*.{ts,tsx}",
    "./context/**/*.{ts,tsx}",
    "./lib/**/*.{ts,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        // Design system TerangaStep — thème blanc & violet
        white: {
          DEFAULT: "#FFFFFF",
          soft: "#FAFAFA",
        },
        violet: {
          50: "#F5F3FF",
          100: "#EDE9FE",
          200: "#DDD6FE",
          300: "#C4B5FD",
          400: "#A78BFA",
          500: "#8B5CF6",
          600: "#7C3AED",
          700: "#6D28D9",
          800: "#5B21B6",
          900: "#4C1D95",
        },
        ink: {
          DEFAULT: "#1C1330",
          light: "#4A4460",
        },
      },
      fontFamily: {
        display: ["var(--font-display)", "sans-serif"],
        body: ["var(--font-body)", "sans-serif"],
      },
      backgroundImage: {
        "gradient-hero":
          "radial-gradient(circle at 20% 20%, rgba(124,58,237,0.15), transparent 45%), radial-gradient(circle at 80% 0%, rgba(196,181,253,0.35), transparent 40%), linear-gradient(180deg, #FFFFFF 0%, #FAFAFA 100%)",
        "gradient-violet":
          "linear-gradient(135deg, #6D28D9 0%, #7C3AED 45%, #A78BFA 100%)",
        "gradient-footer":
          "linear-gradient(180deg, #2E1065 0%, #4C1D95 60%, #6D28D9 100%)",
        "gradient-card": "linear-gradient(160deg, rgba(255,255,255,0.9) 0%, rgba(245,243,255,0.7) 100%)",
      },
      boxShadow: {
        glow: "0 0 30px -5px rgba(124, 58, 237, 0.45)",
        "glow-lg": "0 20px 60px -10px rgba(109, 40, 217, 0.35)",
        card: "0 8px 30px -8px rgba(76, 29, 149, 0.18)",
        "inner-glass": "inset 0 1px 0 0 rgba(255,255,255,0.6)",
      },
      borderRadius: {
        xl2: "1.25rem",
        "3xl": "1.75rem",
      },
      keyframes: {
        float: {
          "0%, 100%": { transform: "translateY(0px)" },
          "50%": { transform: "translateY(-14px)" },
        },
        "pulse-glow": {
          "0%, 100%": { boxShadow: "0 0 0 0 rgba(124,58,237,0.5)" },
          "50%": { boxShadow: "0 0 0 12px rgba(124,58,237,0)" },
        },
        shimmer: {
          "0%": { backgroundPosition: "-200% 0" },
          "100%": { backgroundPosition: "200% 0" },
        },
        marquee: {
          "0%": { transform: "translateX(0%)" },
          "100%": { transform: "translateX(-50%)" },
        },
        "spin-slow": {
          from: { transform: "rotate(0deg)" },
          to: { transform: "rotate(360deg)" },
        },
      },
      animation: {
        float: "float 6s ease-in-out infinite",
        "pulse-glow": "pulse-glow 2s ease-out infinite",
        shimmer: "shimmer 2.5s linear infinite",
        marquee: "marquee 25s linear infinite",
        "spin-slow": "spin-slow 12s linear infinite",
      },
      transitionTimingFunction: {
        premium: "cubic-bezier(0.22, 1, 0.36, 1)",
      },
    },
  },
  plugins: [],
};

export default config;
