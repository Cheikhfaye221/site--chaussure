import { Star } from "lucide-react";
import { cn } from "@/lib/utils";

interface StarRatingProps {
  rating: number;
  size?: number;
  className?: string;
  showValue?: boolean;
}

/**
 * Affiche une note sous forme d'étoiles (pleines / demi via dégradé de fond).
 */
export default function StarRating({
  rating,
  size = 16,
  className,
  showValue = false,
}: StarRatingProps) {
  return (
    <div className={cn("flex items-center gap-1", className)}>
      <div className="flex items-center">
        {Array.from({ length: 5 }).map((_, i) => {
          const fillPercent = Math.max(0, Math.min(1, rating - i)) * 100;
          return (
            <span key={i} className="relative inline-block" style={{ width: size, height: size }}>
              <Star
                size={size}
                className="absolute inset-0 text-violet-200"
                fill="currentColor"
              />
              <span
                className="absolute inset-0 overflow-hidden"
                style={{ width: `${fillPercent}%` }}
              >
                <Star size={size} className="text-violet-600" fill="currentColor" />
              </span>
            </span>
          );
        })}
      </div>
      {showValue && (
        <span className="text-sm font-medium text-ink-light">{rating.toFixed(1)}</span>
      )}
    </div>
  );
}
