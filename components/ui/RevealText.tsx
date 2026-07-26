"use client";

import { motion } from "framer-motion";
import { ElementType } from "react";
import { cn } from "@/lib/utils";

interface RevealTextProps {
  text: string;
  className?: string;
  as?: ElementType;
  splitBy?: "word" | "letter";
  delay?: number;
  once?: boolean;
}

/**
 * Effet "reveal" progressif : le texte apparaît mot par mot ou lettre par
 * lettre (fade + slide-up), déclenché à l'entrée dans le viewport.
 */
export default function RevealText({
  text,
  className,
  as: Tag = "span",
  splitBy = "word",
  delay = 0,
  once = true,
}: RevealTextProps) {
  const units = splitBy === "letter" ? text.split("") : text.split(" ");
  const stagger = splitBy === "letter" ? 0.02 : 0.08;

  const container = {
    hidden: {},
    visible: {
      transition: {
        staggerChildren: stagger,
        delayChildren: delay,
      },
    },
  };

  const child = {
    hidden: { opacity: 0, y: "0.6em", filter: "blur(4px)" },
    visible: {
      opacity: 1,
      y: "0em",
      filter: "blur(0px)",
      transition: { duration: 0.55, ease: [0.22, 1, 0.36, 1] },
    },
  };

  const tagName = typeof Tag === "string" ? Tag : "span";
  const MotionTag = (motion as unknown as Record<string, typeof motion.span>)[
    tagName
  ] ?? motion.span;

  return (
    <MotionTag
      className={cn("inline-block", className)}
      initial="hidden"
      whileInView="visible"
      viewport={{ once, amount: 0.6 }}
      variants={container}
    >
      {units.map((unit, i) => (
        <motion.span
          key={`${unit}-${i}`}
          variants={child}
          className="inline-block will-change-transform"
        >
          {unit}
          {splitBy === "word" && i < units.length - 1 ? "\u00A0" : ""}
        </motion.span>
      ))}
    </MotionTag>
  );
}
