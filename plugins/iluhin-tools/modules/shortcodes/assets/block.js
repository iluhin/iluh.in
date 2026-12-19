/*
 * Iluhin Shortcodes: the "Шорткод ILUHIN" block. A field for shortcode text (paste one you have)
 * with a "+" at its end that opens the shortcode builder and adds the picked code to the field.
 * Saved like the core Shortcode block: the raw text, which WordPress runs as shortcodes.
 */
(({ blocks, element, blockEditor }) => {
  const { createElement: el, RawHTML } = element;

  const Edit = ({ attributes, setAttributes }) => {
    const props = blockEditor.useBlockProps({ className: "ilus-sc" });
    const text = attributes.text || "";
    const [error, setError] = element.useState(false);
    const add = () => {
      const builder = window.IlusBuilder;
      if (!builder || typeof builder.open !== "function") {
        setError(true);
        return;
      }
      setError(false);
      builder.open({
        onInsert: (code) => setAttributes({ text: text.trim() ? text.trimEnd() + "\n" + code : code }),
      });
    };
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
        el("button", {
          type: "button", className: "ilus-sc__add", onClick: add,
          title: "Выбрать шорткод", "aria-label": "Выбрать шорткод", "aria-haspopup": "dialog",
        }, "+")),
      error && el("div", { role: "alert" }, "Конструктор шорткодов не загрузился. Сохраните изменения и обновите страницу."));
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
