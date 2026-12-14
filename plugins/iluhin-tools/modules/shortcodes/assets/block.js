/*
 * Iluhin Shortcodes: the "Шорткод ILUHIN" block. It only opens the shortcode builder and then
 * replaces itself with a core Shortcode block holding the code, so posts keep plain shortcodes.
 */
(({ blocks, element, components, data, blockEditor }) => {
  const { createElement: el, useEffect, useRef } = element;

  const Edit = ({ clientId }) => {
    const props = blockEditor.useBlockProps();
    const opened = useRef(false);
    const open = () => window.IlusBuilder?.open({
      onInsert: (code) => data.dispatch("core/block-editor").replaceBlocks(clientId, blocks.createBlock("core/shortcode", { text: code })),
    });
    // Open once right after the block is inserted; the button reopens it after Close.
    useEffect(() => {
      if (!opened.current) { opened.current = true; open(); }
    }, []);
    return el("div", props,
      el(components.Placeholder, {
        icon: "editor-code",
        label: "Шорткод ILUHIN",
        instructions: "Выберите шорткод и настройте его в окне с предпросмотром.",
      }, el(components.Button, { variant: "primary", onClick: open }, "Выбрать шорткод")));
  };

  blocks.registerBlockType("iluhin/shortcode", {
    apiVersion: 3,
    title: "Шорткод ILUHIN",
    description: "Выберите шорткод и настройте его в окне с предпросмотром.",
    icon: "editor-code",
    category: "widgets",
    keywords: ["шорткод", "shortcode", "iluhin", "слайдер", "спойлер"],
    supports: { html: false },
    edit: Edit,
    save: () => null,
  });
})(window.wp);
