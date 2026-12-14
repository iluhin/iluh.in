/* Iluhin Shortcodes: the "Шорткод ILUHIN" block opens the shortcode builder. */
(({ blocks, element }) => {
  blocks.registerBlockType("iluhin/shortcode", {
    apiVersion: 3,
    title: "Шорткод ILUHIN",
    description: "Выберите шорткод и настройте его в окне с предпросмотром.",
    icon: "editor-code",
    category: "widgets",
    keywords: ["шорткод", "shortcode", "iluhin"],
    supports: { html: false },
    edit: () => element.createElement("p", null, "Шорткод ILUHIN"),
    save: () => null,
  });
})(window.wp);
