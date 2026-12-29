/*
 * Iluhin Shortcodes: the "Шорткод ILUHIN" block. A field for shortcode text (paste one you have)
 * with a "+" at its end that opens the shortcode builder and adds the picked code to the field.
 * A pencil next to it opens the same window for the shortcode already in the field.
 * Saved like the core Shortcode block: the raw text, which WordPress runs as shortcodes.
 */
(({ blocks, element, blockEditor }) => {
  const { createElement: el, RawHTML } = element;

  const TEXT_ONLY = "Этот шорткод можно изменить только текстом";

  const Edit = ({ attributes, setAttributes }) => {
    const props = blockEditor.useBlockProps({ className: "ilus-sc" });
    const text = attributes.text || "";
    const [error, setError] = element.useState("");
    const add = () => {
      const builder = window.IlusBuilder;
      if (!builder || typeof builder.open !== "function") {
        setError("Конструктор шорткодов не загрузился. Сохраните изменения и обновите страницу.");
        return;
      }
      setError("");
      builder.open({
        onInsert: (code) => setAttributes({ text: text.trim() ? text.trimEnd() + "\n" + code : code }),
      });
    };
    const found = window.IlusBuilder?.find?.(text) || [];
    const edit = (event) => {
      // Several shortcodes in one field: the one with the cursor, else the first.
      const field = event.currentTarget.closest(".ilus-sc__row").querySelector("textarea");
      const at = field ? field.selectionStart : 0;
      const one = found.find((part) => at >= part.start && at <= part.end) || found.find((part) => part.state);
      setError(one.state ? "" : TEXT_ONLY);
      if (!one.state) return;
      window.IlusBuilder.open({
        edit: one.state,
        onInsert: (code) => setAttributes({ text: text.slice(0, one.start) + code + text.slice(one.end) }),
      });
    };
    const editable = found.some((part) => part.state);
    const editTitle = editable ? "Изменить шорткод" : TEXT_ONLY;
    return el("div", props,
      el("div", { className: "ilus-sc__label" },
        el("span", { className: "dashicons dashicons-editor-code", "aria-hidden": "true" }), "Шорткод ILUHIN"),
      el("div", { className: "ilus-sc__row" },
        el(blockEditor.PlainText, {
          className: "ilus-sc__input",
          value: text,
          onChange: (value) => setAttributes({ text: value }),
          placeholder: "Введите шорткод здесь…",
          "aria-label": "Шорткод",
        }),
        found.length > 0 && el("button", {
          type: "button", className: "ilus-sc__edit", onClick: edit, disabled: !editable,
          title: editTitle, "aria-label": editTitle, "aria-haspopup": "dialog",
        }, el("span", { className: "dashicons dashicons-edit", "aria-hidden": "true" })),
        el("button", {
          type: "button", className: "ilus-sc__add", onClick: add,
          title: "Выбрать шорткод", "aria-label": "Выбрать шорткод", "aria-haspopup": "dialog",
        }, "+")),
      error && el("div", { role: "alert" }, error));
  };

  blocks.registerBlockType("iluhin/shortcode", {
    apiVersion: 3,
    title: "Шорткод ILUHIN",
    description: "Вставьте шорткод или нажмите «+», чтобы выбрать и настроить его в окне с предпросмотром.",
    icon: "editor-code",
    category: "theme",
    keywords: ["шорткод", "shortcode", "iluhin", "слайдер", "спойлер"],
    attributes: { text: { type: "string", source: "raw" } },
    supports: { html: false, className: false, customClassName: false },
    edit: Edit,
    save: ({ attributes }) => el(RawHTML, null, attributes.text || ""),
  });
})(window.wp);
