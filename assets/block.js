(() => {
  const el = wp.element.createElement;
  wp.blocks.registerBlockType("facultyhub/directory", {
    apiVersion: 3,
    title: "FacultyHub Directory",
    icon: "groups",
    category: "widgets",
    attributes: {
      department: { type: "string", default: "" },
      preset: { type: "string", default: "standard" },
    },
    edit: ({ attributes, setAttributes }) =>
      el(
        "div",
        wp.blockEditor.useBlockProps(),
        el("strong", {}, "FacultyHub Directory"),
        el(wp.components.TextControl, {
          label: "Department slug (optional)",
          value: attributes.department,
          onChange: (v) => setAttributes({ department: v }),
        }),
        el(wp.components.TextControl, {
          label: "Design preset key",
          value: attributes.preset,
          onChange: (v) => setAttributes({ preset: v }),
        }),
        el("p", {}, "Preview on the published or staging page."),
      ),
    save: () => null,
  });
})();
