"use client";

import { useRef, useState } from "react";
import { useMutation } from "@tanstack/react-query";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import { Camera, Loader2, ScanLine } from "lucide-react";
import { api, ApiError } from "@/lib/api";
import { useFeature } from "@/lib/billing";
import { LockedFeature } from "./fields";
import type { BodyForm } from "./form";

/** What the server read from the photo. Missing fields weren't readable. */
export type PhotoValues = Partial<Omit<BodyForm, "measured_on">> & { measured_on?: string };

/**
 * Pro: upload a photo of an InBody report and the numbers fill the form for the member to check.
 * The photo goes to the photo-reading model and isn't kept. Free members see the locked card.
 */
export function InbodyPhoto({ onRead }: { onRead: (values: PhotoValues) => void }) {
  const t = useTranslations("onboarding.body");
  const locale = useLocale();
  const feature = useFeature("inbody_photo");
  const input = useRef<HTMLInputElement>(null);
  const [tooBig, setTooBig] = useState(false);
  const read = useMutation({
    mutationFn: (photo: File) => {
      const body = new FormData();
      body.append("photo", photo);
      return api<PhotoValues>("/inbody-scans/read-photo", { method: "POST", body, locale });
    },
    onSuccess: onRead,
  });
  const err = read.error instanceof ApiError ? read.error : null;

  if (!feature.enabled) {
    return <LockedFeature feature="inbody_photo" icon={ScanLine} title={t("photoTitle")} description={t("photoDesc")} />;
  }

  return (
    <div className="space-y-2">
      <input
        ref={input}
        type="file"
        accept="image/jpeg,image/png,image/webp"
        capture="environment"
        className="hidden"
        onChange={(e) => {
          const file = e.target.files?.[0];
          e.target.value = "";
          if (!file) return;
          setTooBig(file.size > 8 * 1024 * 1024);
          if (file.size > 8 * 1024 * 1024) return read.reset();
          read.mutate(file);
        }}
      />
      <motion.button
        type="button"
        whileTap={{ scale: 0.98 }}
        disabled={read.isPending}
        onClick={() => input.current?.click()}
        className="relative flex w-full items-center gap-3 overflow-hidden rounded-xl border border-dashed border-primary/50 bg-primary/5 p-4 text-start transition hover:border-primary hover:bg-primary/10 disabled:cursor-wait"
      >
        {read.isPending && (
          <motion.span
            className="absolute inset-x-0 h-0.5 bg-gradient-to-r from-transparent via-primary to-transparent"
            initial={{ top: "0%" }}
            animate={{ top: ["0%", "100%", "0%"] }}
            transition={{ duration: 2, repeat: Infinity, ease: "easeInOut" }}
          />
        )}
        <span className="grid size-10 shrink-0 place-items-center rounded-lg bg-primary/15 text-primary-light">
          {read.isPending ? <Loader2 className="size-5 animate-spin" /> : <Camera className="size-5" />}
        </span>
        <span className="min-w-0 flex-1">
          <span className="block font-semibold">{read.isPending ? t("photoReading") : t("photoTitle")}</span>
          <span className="mt-0.5 block text-xs text-muted">{read.isPending ? t("photoReadingHint") : t("photoUpload")}</span>
        </span>
      </motion.button>
      <AnimatePresence>
        {(err || tooBig) && (
          <motion.p initial={{ opacity: 0, y: -4 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0 }} role="alert" className="text-xs text-danger">
            {tooBig ? t("photoTooBig") : (err?.errors.photo?.[0] ?? err?.message)}
          </motion.p>
        )}
      </AnimatePresence>
    </div>
  );
}
