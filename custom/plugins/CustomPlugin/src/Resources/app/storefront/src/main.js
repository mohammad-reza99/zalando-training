import CloseTopbarPlugin from "./close-topbar-plugin/close-topbar-plugin.plugin";

const PluginManager = window.PluginManager;

PluginManager.register(
  "CloseTopbarPlugin",
  CloseTopbarPlugin,
  "[data-close-topbar-plugin]"
);
