"use client";

import { FormEvent, useState } from "react";
import { motion } from "framer-motion";
import { CheckCircle2, Send } from "lucide-react";

export default function ContactForm() {
  const [submitted, setSubmitted] = useState(false);
  const [form, setForm] = useState({ name: "", email: "", message: "" });

  function handleSubmit(e: FormEvent) {
    e.preventDefault();
    setSubmitted(true);
    setForm({ name: "", email: "", message: "" });
    setTimeout(() => setSubmitted(false), 4000);
  }

  if (submitted) {
    return (
      <motion.div
        initial={{ opacity: 0, scale: 0.95 }}
        animate={{ opacity: 1, scale: 1 }}
        className="flex flex-col items-center justify-center py-14 text-center"
      >
        <motion.div
          initial={{ scale: 0 }}
          animate={{ scale: 1 }}
          transition={{ type: "spring", stiffness: 300, damping: 15 }}
          className="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 text-emerald-600"
        >
          <CheckCircle2 size={30} />
        </motion.div>
        <h3 className="mt-4 font-display text-xl font-bold text-ink">
          Message envoyé !
        </h3>
        <p className="mt-2 max-w-xs text-sm text-ink-light">
          Merci de nous avoir contactés. Notre équipe vous répondra très vite.
        </p>
      </motion.div>
    );
  }

  return (
    <form onSubmit={handleSubmit} className="space-y-5">
      <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <div>
          <label className="mb-1.5 block text-sm font-medium text-ink">Nom complet</label>
          <input
            required
            value={form.name}
            onChange={(e) => setForm({ ...form, name: e.target.value })}
            placeholder="Votre nom"
            className="w-full rounded-xl border border-violet-200 px-4 py-3 text-sm outline-none transition-colors focus:border-violet-500"
          />
        </div>
        <div>
          <label className="mb-1.5 block text-sm font-medium text-ink">E-mail</label>
          <input
            required
            type="email"
            value={form.email}
            onChange={(e) => setForm({ ...form, email: e.target.value })}
            placeholder="vous@exemple.com"
            className="w-full rounded-xl border border-violet-200 px-4 py-3 text-sm outline-none transition-colors focus:border-violet-500"
          />
        </div>
      </div>
      <div>
        <label className="mb-1.5 block text-sm font-medium text-ink">Message</label>
        <textarea
          required
          rows={5}
          value={form.message}
          onChange={(e) => setForm({ ...form, message: e.target.value })}
          placeholder="Comment pouvons-nous vous aider ?"
          className="w-full resize-none rounded-xl border border-violet-200 px-4 py-3 text-sm outline-none transition-colors focus:border-violet-500"
        />
      </div>
      <motion.button
        type="submit"
        whileHover={{ scale: 1.02 }}
        whileTap={{ scale: 0.98 }}
        className="flex w-full items-center justify-center gap-2 rounded-full bg-gradient-violet px-8 py-4 font-medium text-white shadow-glow transition-shadow hover:shadow-glow-lg"
      >
        Envoyer le message <Send size={16} />
      </motion.button>
    </form>
  );
}
