import { ReactNode } from "react";
import { cn } from "@/lib/utils";

interface BadgeProps {
  children: ReactNode;
  variant?: "solid" | "soft" | "outline";
  className?: string;
}

export default function Badge({ children, variant = "soft", className }: BadgeProps) {
  const styles = {
    solid: "bg-gradient-violet text-white",
    soft: "bg-violet-100 text-violet-700",
    outline: "border border-violet-300 text-violet-700 bg-white/80",
  };

  return (
    <span
      className={cn(
        "inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold tracking-wide",
        styles[variant],
        className
      )}
    >
      {children}
    </span>
  );
}
