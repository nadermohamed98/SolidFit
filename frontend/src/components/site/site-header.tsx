"use client";

import { useEffect, useState } from "react";
import { motion, useScroll, useSpring } from "framer-motion";
import { useTranslations } from "next-intl";
import { Dumbbell } from "lucide-react";
import { Link } from "@/i18n/navigation";
import { LanguageSwitch } from "@/components/language-switch";
import { cn } from "@/lib/utils";

export function SiteHeader() {
  const t = useTranslations("nav");
  const [scrolled, setScrolled] = useState(false);
  const { scrollYProgress } = useScroll();
  const progress = useSpring(scrollYProgress, { stiffness: 120, damping: 30 });

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 12);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  return (
    <motion.header
      initial={{ y: -40, opacity: 0 }}
      animate={{ y: 0, opacity: 1 }}
      transition={{ duration: 0.6, ease: "easeOut" }}
      className={cn("fixed inset-x-0 top-0 z-50 transition-all", scrolled ? "glass py-3" : "py-5")}
    >
      <motion.div style={{ scaleX: progress }} className="absolute inset-x-0 bottom-0 h-0.5 origin-left bg-gradient-to-r from-primary via-secondary to-accent rtl:origin-right" />
      <div className="mx-auto flex max-w-7xl items-center justify-between gap-6 px-6">
        <Link href="/" className="flex items-center gap-2 text-lg font-bold">
          <span className="grid size-9 place-items-center rounded-xl bg-gradient-to-br from-primary to-secondary text-on-primary">
            <Dumbbell className="size-5" />
          </span>
          SolidFit
        </Link>

        <nav className="hidden items-center gap-8 text-sm text-subtle md:flex">
          <Link href="/#how" className="hover:text-fg">{t("how")}</Link>
          <Link href="/#features" className="hover:text-fg">{t("features")}</Link>
          <Link href="/#pricing" className="hover:text-fg">{t("pricing")}</Link>
          <Link href="/coaches" className="hover:text-fg">{t("coaches")}</Link>
          <Link href="/#faq" className="hover:text-fg">{t("faq")}</Link>
        </nav>

        <div className="flex items-center gap-3 text-sm">
          <LanguageSwitch />
          <Link href="/login" className="hidden text-subtle hover:text-fg sm:inline">{t("login")}</Link>
          <Link
            href="/login"
            className="rounded-full bg-primary px-4 py-2 font-semibold text-on-primary shadow-lg shadow-primary/30 transition hover:bg-primary-light"
          >
            {t("start")}
          </Link>
        </div>
      </div>
    </motion.header>
  );
}
