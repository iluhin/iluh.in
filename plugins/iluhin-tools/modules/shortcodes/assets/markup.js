/*
 * Iluhin Shortcodes: shortcode text <-> the builder's form state.
 * write(schema, state) makes the text; find(schema, text) reads the shortcodes back, for editing.
 * State: { tag, values, content, items: [{ values, content }] }. A state read from text also has, on every
 * level, `prefix` (ilu or su), `raw` (name -> [attribute as written, its value in the form]) and `extra`
 * (attributes the form does not know). An attribute nobody changed goes back exactly as it was written.
 */
((root, make) => {
  if (typeof module === "object" && module.exports) module.exports = make();
  else root.IlusMarkup = make();
})(typeof self === "undefined" ? globalThis : self, () => {
  // Kinds the visitor types: written whenever filled. Choices: written only when they differ from the default.
  const FREE = ["text", "textarea", "url", "icon", "image", "media", "datetime-local"];

  /* ---------- state -> text ---------- */

  const clean = (v) => String(v).replace(/"/g, "”").replace(/\[/g, "(").replace(/\]/g, ")");
  const defaults = (fields) => Object.fromEntries(Object.entries(fields).map(([n, f]) => [n, f.default]));

  const attrs = (fields, node, always) => Object.entries(fields).map(([n, f]) => {
    const v = node.values[n] ?? "";
    const raw = node.raw?.[n];
    if (raw && raw[1] === v) return ` ${raw[0]}`;
    const write = raw || always.includes(n) || (FREE.includes(f.type) ? v !== "" : String(v) !== String(f.default));
    return write ? ` ${n}="${clean(v)}"` : "";
  }).join("") + (node.extra || []).map((text) => ` ${text}`).join("");

  const tagText = (tag, fields, node, content, inner = "", always = []) => {
    const name = `${node.prefix || "ilu"}_${tag}`;
    const open = `[${name}${attrs(fields, node, always)}]`;
    if (inner) return `${open}\n${inner}\n[/${name}]`;
    return content === false ? open : `${open}${content}[/${name}]`;
  };

  const write = (schema, state) => {
    const e = schema[state.tag];
    const inner = e.child
      ? state.items.map((it) => tagText(e.child.tag, e.child.fields, it, e.child.content === false ? false : it.content)).join("\n")
      : "";
    const content = e.content === false || (e.child && !inner && !state.content) ? false : state.content;
    // Stories have their own server defaults (9:16, autoplay), so the form's values must be written out.
    const always = state.tag === "goal" ? ["value", "max"] : state.tag === "slider" && state.values.view === "stories" ? ["ratio", "autoplay"] : [];
    return tagText(state.tag, e.fields, state, content, inner, always);
  };

  /* ---------- text -> state ---------- */

  /** Every shortcode of these names, the way WordPress matches them: the first closing tag of the same name ends it. */
  const scan = (text, names) => {
    const open = new RegExp(`\\[(\\[?)(ilu|su)_(${names.join("|")})(?![\\w-])([^\\]]*)\\]`, "g");
    const found = [];
    for (let m = open.exec(text); m; m = open.exec(text)) {
      const [whole, escaped, prefix, tag] = m;
      const selfClosed = m[4].endsWith("/");
      const close = `[/${prefix}_${tag}]`;
      const at = selfClosed ? -1 : text.indexOf(close, open.lastIndex);
      const end = at < 0 ? open.lastIndex : at + close.length;
      // [[tag]] is a shortcode shown as text.
      if (!(escaped && text[end] === "]")) {
        found.push({
          prefix, tag, end,
          start: m.index + escaped.length,
          attrs: selfClosed ? m[4].slice(0, -1) : m[4],
          content: at < 0 ? null : text.slice(m.index + whole.length, at),
        });
      }
      open.lastIndex = end;
    }
    return found;
  };

  const YES = ["yes", "true", "1", "on", "да"]; // as ilus_yes() in helpers.php
  const forForm = (field, v) => {
    if (field.type === "toggle") return YES.includes(v.trim().toLowerCase()) ? "yes" : "no";
    if (field.type === "datetime-local") return v.trim().replace(" ", "T");
    if (field.type === "color") return v.trim().replace(/^#([\da-f])([\da-f])([\da-f])$/i, "#$1$1$2$2$3$3");
    return v;
  };

  const readNode = (fields, part, absent = {}) => {
    // A typed field missing from the text was left empty; a missing choice means its default.
    const values = Object.fromEntries(Object.entries(fields).map(([n, f]) => [n, FREE.includes(f.type) ? "" : f.default]));
    const node = { prefix: part.prefix, values: { ...values, ...absent }, raw: {}, extra: [] };
    for (const m of part.attrs.matchAll(/([\w-]+)\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"']+))|"[^"]*"|'[^']*'|\S+/g)) {
      const name = (m[1] || "").toLowerCase();
      if (Object.hasOwn(fields, name)) {
        node.values[name] = forForm(fields[name], m[2] ?? m[3] ?? m[4]);
        node.raw[name] = [m[0], node.values[name]];
      } else {
        node.extra.push(m[0]);
      }
    }
    return node;
  };

  /** Server defaults that differ from what the form offers for a new shortcode. */
  const serverDefaults = (part) => {
    if (part.tag === "goal") return { value: "65", max: "100" };
    if (part.tag === "slider" && /\bview\s*=\s*["']?stories\b/i.test(part.attrs)) return { ratio: "9:16", autoplay: "yes" };
    return {};
  };

  /** Form state of one shortcode, or null when the form could not show all of it. */
  const readPart = (schema, part) => {
    const e = schema[part.tag];
    const state = { tag: part.tag, ...readNode(e.fields, part, serverDefaults(part)), content: "", items: [] };
    const text = part.content || "";
    if (!e.child) {
      if (e.content === false && text.trim()) return null;
      return { ...state, content: text };
    }
    const kids = scan(text, [e.child.tag]);
    const between = kids.reduceRight((rest, kid) => rest.slice(0, kid.start) + rest.slice(kid.end), text);
    if (between.trim() || (e.child.content === false && kids.some((kid) => (kid.content || "").trim()))) return null;
    return {
      ...state,
      items: kids.map((kid) => ({ ...readNode(e.child.fields, kid), content: kid.content || "", open: false })),
    };
  };

  /** Top-level shortcodes of the text: [{ start, end, tag, state }], state is null when only the text can be edited. */
  const find = (schema, text) => scan(text, Object.keys(schema))
    .map((part) => ({ start: part.start, end: part.end, tag: part.tag, state: readPart(schema, part) }));

  return { defaults, write, find };
});
