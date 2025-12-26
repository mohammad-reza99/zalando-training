const { PluginBaseClass } = window;

export default class CloseTopbarPlugin extends PluginBaseClass {
  static options = {
    closeButtonSelector: "#topbarCloseBtn",
    closeEffect: "",
  };

  init() {
    this.registerEvent();
  }

  registerEvent() {
    const topbar = this.el;
    const closeButton = this.el.querySelector(this.options.closeButtonSelector);

    closeButton?.addEventListener("click", () => {
      if (this.options.closeEffect === "default") {
        topbar.style.display = "none";
      } else if (this.options.closeEffect === "fade") {
        topbar.classList.add("hide");
      }
    });
  }
}
