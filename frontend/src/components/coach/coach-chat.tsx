"use client";

import { ChatSkeleton } from "@/components/ui/skeleton";
import { useEffect, useRef, useState } from "react";
import { AnimatePresence, motion } from "framer-motion";
import { useLocale, useTranslations } from "next-intl";
import ReactMarkdown from "react-markdown";
import { Bot, Loader2, SendHorizontal, Sparkles, Trash2 } from "lucide-react";
import { ApiError } from "@/lib/api";
import { useFeature } from "@/lib/billing";
import { useAskCoach, useClearCoach, useCoachHistory, type CoachMessage } from "@/lib/coach";
import { formatDate, formatNumber } from "@/lib/format";
import { cn } from "@/lib/utils";
import { useUpgrade } from "@/components/billing/upgrade";

const STARTERS = ["night", "protein", "plateau", "cheap"] as const;

/** Compact markdown for chat bubbles (lists and bold are common in answers). */
function ChatText({ children }: { children: string }) {
  return (
    <ReactMarkdown
      components={{
        p: (p) => <p className="my-1.5 leading-7 first:mt-0 last:mb-0" {...p} />,
        ul: (p) => <ul className="my-1.5 list-disc space-y-1 ps-5" {...p} />,
        ol: (p) => <ol className="my-1.5 list-decimal space-y-1 ps-5" {...p} />,
        strong: (p) => <strong className="font-semibold text-fg" {...p} />,
        h3: (p) => <p className="mt-2 font-semibold text-fg" {...p} />,
        a: (p) => <span {...p} />,
      }}
    >
      {children}
    </ReactMarkdown>
  );
}

function Bubble({ m }: { m: CoachMessage }) {
  const mine = m.role === "user";
  return (
    <motion.div
      layout
      initial={{ opacity: 0, y: 12, scale: 0.98 }}
      animate={{ opacity: 1, y: 0, scale: 1 }}
      transition={{ duration: 0.25 }}
      className={cn("flex gap-2.5", mine && "flex-row-reverse")}
    >
      {!mine && (
        <span className="grid size-8 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-primary to-secondary text-on-primary">
          <Bot className="size-4" />
        </span>
      )}
      <div
        dir="auto"
        className={cn(
          "max-w-[85%] rounded-2xl px-4 py-2.5 text-sm",
          mine ? "rounded-se-md bg-primary text-on-primary" : "glass rounded-ss-md text-subtle",
        )}
      >
        {mine ? <p className="whitespace-pre-wrap leading-7">{m.content}</p> : <ChatText>{m.content}</ChatText>}
      </div>
    </motion.div>
  );
}

function Typing() {
  return (
    <motion.div initial={{ opacity: 0, y: 8 }} animate={{ opacity: 1, y: 0 }} exit={{ opacity: 0 }} className="flex gap-2.5">
      <span className="grid size-8 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-primary to-secondary text-on-primary">
        <Bot className="size-4" />
      </span>
      <div className="glass flex items-center gap-1.5 rounded-2xl rounded-ss-md px-4 py-3.5">
        {[0, 1, 2].map((i) => (
          <motion.span
            key={i}
            className="size-2 rounded-full bg-primary-light"
            animate={{ opacity: [0.3, 1, 0.3], y: [0, -3, 0] }}
            transition={{ duration: 1, repeat: Infinity, delay: i * 0.15 }}
          />
        ))}
      </div>
    </motion.div>
  );
}

export function CoachChat() {
  const t = useTranslations("coach");
  const locale = useLocale();
  const history = useCoachHistory();
  const ask = useAskCoach();
  const clear = useClearCoach();
  const upgrade = useUpgrade();
  const feature = useFeature("coach_chat");
  const [text, setText] = useState("");
  const end = useRef<HTMLDivElement>(null);
  const input = useRef<HTMLTextAreaElement>(null);

  const messages = history.data?.messages ?? [];
  const quota = history.data?.quota ?? feature;
  const usedUp = quota.enabled && quota.remaining === 0;
  const err = ask.error instanceof ApiError ? ask.error : null;

  useEffect(() => {
    end.current?.scrollIntoView({ behavior: "smooth", block: "end" });
  }, [messages.length, ask.isPending]);

  function send(message: string) {
    const m = message.trim();
    if (m.length < 2 || ask.isPending) return;
    if (usedUp) return upgrade("coach_chat");
    setText("");
    ask.mutate(m, {
      onError: (e) => {
        setText(m);
        if (e instanceof ApiError && (e.code === "quota_exceeded" || e.code === "upgrade_required") && e.data.can_upgrade !== false) upgrade("coach_chat");
      },
    });
  }

  return (
    <div className="mx-auto flex min-h-[calc(100dvh-4rem)] max-w-3xl flex-col px-4 sm:px-6">
      <div className="flex items-center justify-between gap-3 py-5">
        <div>
          <h1 className="flex items-center gap-2 text-2xl font-bold">
            <Sparkles className="size-5 text-primary-light" /> {t("title")}
          </h1>
          <p className="text-sm text-muted">{t("subtitle")}</p>
        </div>
        {messages.length > 0 && (
          <button
            onClick={() => clear.mutate()}
            disabled={clear.isPending}
            className="flex items-center gap-1.5 rounded-lg border border-border px-3 py-1.5 text-xs text-muted transition hover:border-danger/60 hover:text-danger"
          >
            <Trash2 className="size-3.5" /> {t("clear")}
          </button>
        )}
      </div>

      <div className="flex-1 space-y-4 pb-6">
        {history.isLoading ? (
          <ChatSkeleton />
        ) : messages.length === 0 ? (
          <motion.div initial={{ opacity: 0, y: 16 }} animate={{ opacity: 1, y: 0 }} className="glass mt-6 rounded-3xl p-8 text-center">
            <motion.span
              animate={{ y: [0, -6, 0] }}
              transition={{ duration: 3, repeat: Infinity }}
              className="mx-auto grid size-14 place-items-center rounded-2xl bg-gradient-to-br from-primary to-secondary text-on-primary shadow-lg shadow-primary/30"
            >
              <Bot className="size-7" />
            </motion.span>
            <h2 className="mt-4 text-lg font-bold">{t("emptyTitle")}</h2>
            <p className="mx-auto mt-1 max-w-md text-sm text-muted">{t("emptySub")}</p>
            <div className="mt-6 grid gap-2 sm:grid-cols-2">
              {STARTERS.map((k, i) => (
                <motion.button
                  key={k}
                  initial={{ opacity: 0, y: 8 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: 0.15 + i * 0.07 }}
                  onClick={() => send(t(`starters.${k}`))}
                  className="rounded-xl border border-border bg-bg/40 px-4 py-3 text-start text-sm text-subtle transition hover:border-primary/60 hover:text-fg"
                >
                  {t(`starters.${k}`)}
                </motion.button>
              ))}
            </div>
          </motion.div>
        ) : (
          messages.map((m) => <Bubble key={m.id} m={m} />)
        )}
        <AnimatePresence>{ask.isPending && <Typing />}</AnimatePresence>
        {err && err.code !== "quota_exceeded" && err.code !== "upgrade_required" && (
          <p role="alert" className="rounded-xl border border-danger/40 bg-danger/10 p-3 text-sm text-danger">
            {err.errors.message?.[0] ?? err.message}
          </p>
        )}
        <div ref={end} />
      </div>

      {/* Composer */}
      <div className="sticky bottom-0 -mx-4 border-t border-border/60 bg-bg/85 px-4 pb-4 pt-3 backdrop-blur-lg sm:mx-0 sm:rounded-t-2xl sm:border-x sm:px-4">
        <form
          onSubmit={(e) => {
            e.preventDefault();
            send(text);
          }}
          className="flex items-end gap-2"
        >
          <textarea
            ref={input}
            value={text}
            dir="auto"
            onChange={(e) => setText(e.target.value)}
            onKeyDown={(e) => {
              if (e.key === "Enter" && !e.shiftKey && !e.nativeEvent.isComposing) {
                e.preventDefault();
                send(text);
              }
            }}
            rows={1}
            maxLength={1000}
            placeholder={t("placeholder")}
            className="max-h-40 min-h-12 flex-1 resize-none rounded-xl border border-border bg-surface px-4 py-3 text-sm outline-none transition [field-sizing:content] focus:border-primary"
          />
          <motion.button
            whileTap={{ scale: 0.9 }}
            type="submit"
            disabled={ask.isPending || text.trim().length < 2}
            aria-label={t("send")}
            className="grid size-12 shrink-0 place-items-center rounded-xl bg-gradient-to-r from-primary to-secondary text-on-primary transition disabled:opacity-40"
          >
            {ask.isPending ? <Loader2 className="size-5 animate-spin" /> : <SendHorizontal className="size-5 rtl:rotate-180" />}
          </motion.button>
        </form>
        <div className="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-muted">
          <span>{t("disclaimer")}</span>
          {quota.enabled && quota.limit != null && (
            <span className={cn(usedUp && "text-warning")}>
              {usedUp
                ? t("usedUp", { time: quota.resets_at ? formatDate(quota.resets_at, locale, "short", true) : "" })
                : t("left", { count: quota.remaining ?? 0, left: formatNumber(quota.remaining ?? 0, locale) })}
              {usedUp && (
                <button onClick={() => upgrade("coach_chat")} className="ms-2 font-semibold text-primary-light hover:underline">
                  {t("more")}
                </button>
              )}
            </span>
          )}
        </div>
      </div>
    </div>
  );
}
