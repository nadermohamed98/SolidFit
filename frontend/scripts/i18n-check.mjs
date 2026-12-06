// Fails when the Arabic and English message files drift apart: a key that exists in only one
// language, or a message whose {placeholders} differ. Runs with `npm run lint`.
import { readFileSync } from "node:fs";
import { fileURLToPath } from "node:url";
import { dirname, join } from "node:path";

const root = join(dirname(fileURLToPath(import.meta.url)), "..", "messages");
const locales = ["ar", "en"];

const flatten = (obj, prefix = "") =>
  Object.entries(obj).flatMap(([k, v]) =>
    v && typeof v === "object" ? flatten(v, `${prefix}${k}.`) : [[`${prefix}${k}`, String(v)]],
  );

// Names used as {name} or {name, plural, ...}; words inside plural branches are not placeholders.
const placeholders = (message) => [...new Set([...message.matchAll(/\{([A-Za-z_]\w*)\s*[,}]/g)].map((m) => m[1]))].sort();

const messages = Object.fromEntries(
  locales.map((l) => [l, new Map(flatten(JSON.parse(readFileSync(join(root, `${l}.json`), "utf8"))))]),
);

const problems = [];
for (const locale of locales) {
  for (const other of locales.filter((l) => l !== locale)) {
    for (const key of messages[locale].keys()) {
      if (!messages[other].has(key)) problems.push(`"${key}" is in ${locale}.json but missing in ${other}.json`);
    }
  }
}
for (const [key, en] of messages.en) {
  const ar = messages.ar.get(key);
  if (ar === undefined) continue;
  const a = placeholders(en).join(","), b = placeholders(ar).join(",");
  if (a !== b) problems.push(`"${key}" placeholders differ: en {${a}} vs ar {${b}}`);
  if (!ar.trim() || !en.trim()) problems.push(`"${key}" is empty`);
}

if (problems.length) {
  console.error(`i18n check failed (${problems.length}):\n- ${[...new Set(problems)].join("\n- ")}`);
  process.exit(1);
}
console.log(`i18n check passed: ${messages.en.size} messages in ${locales.join(" + ")}.`);
