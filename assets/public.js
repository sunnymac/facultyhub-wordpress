(() => {
  "use strict";
  async function load(url) {
    const r = await fetch(url, { cache: "no-store", credentials: "omit" });
    if (!r.ok) throw Error("Unavailable");
    const d = await r.json();
    if (typeof d.html !== "string") throw Error("Invalid response");
    return d.html;
  }
  function init(root) {
    if (root.dataset.fhLoaded) return;
    root.dataset.fhLoaded = "1";
    load(root.dataset.fhEndpoint)
      .then((h) => {
        root.innerHTML = h;
      })
      .catch(() => {
        root.textContent =
          "Faculty information is temporarily unavailable. Please refresh the page.";
      });
  }
  async function navigate(root, page, typing) {
    clearTimeout(root.timer);
    const version = (root.version = (root.version || 0) + 1);
    const input = root.querySelector(".fh-search");
    const url = new URL(root.dataset.fhEndpoint, location.href);
    url.searchParams.set("page", page);
    url.searchParams.set("q", input?.value || "");
    try {
      const html = await load(url);
      if (root.version !== version) return;
      const focus = typing && document.activeElement === input;
      root.innerHTML = html;
      if (focus) {
        const next = root.querySelector(".fh-search");
        next.focus();
        next.setSelectionRange(next.value.length, next.value.length);
      }
      if (!typing) {
        root.tabIndex = -1;
        root.focus();
        root.scrollIntoView({ block: "start" });
      }
    } catch {
      if (root.version === version)
        root.textContent = "Directory unavailable. Please reload.";
    }
  }
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) {
      document.querySelectorAll(".fh-dialog").forEach((d) => d.close());
      document.querySelectorAll("[data-fh-endpoint]").forEach((root) => {
        root.replaceChildren();
        delete root.dataset.fhLoaded;
        init(root);
      });
    }
  });
  function scan() {
    document.querySelectorAll("[data-fh-endpoint]").forEach(init);
  }
  document.addEventListener("DOMContentLoaded", scan);
  if (document.readyState !== "loading") scan();
  new MutationObserver(scan).observe(document.documentElement, {
    childList: true,
    subtree: true,
  });
  document.addEventListener("input", (e) => {
    if (!e.target.matches(".fh-search")) return;
    if (e.target.dataset.fhRemote) {
      const root = e.target.closest("[data-fh-endpoint]");
      clearTimeout(root.timer);
      root.version = (root.version || 0) + 1;
      root.timer = setTimeout(() => navigate(root, 1, true), 350);
      return;
    }
    const section = e.target.closest(".fh-directory");
    let n = 0;
    section.querySelectorAll(".fh-card").forEach((c) => {
      c.hidden = !c.dataset.fhSearch.includes(
        e.target.value.toLowerCase().trim(),
      );
      if (!c.hidden) n++;
    });
    const empty = section.querySelector(".fh-empty");
    if (empty) empty.hidden = n !== 0;
  });
  document.addEventListener("click", async (e) => {
    const pager = e.target.closest("[data-fh-page]");
    if (pager) {
      navigate(
        pager.closest("[data-fh-endpoint]"),
        pager.dataset.fhPage,
        false,
      );
      return;
    }
    const b = e.target.closest(".fh-preview");
    if (e.target.closest(".fh-print")) {
      window.print();
      return;
    }
    if (!b) return;
    const dialog = document.createElement("dialog");
    if (!dialog.showModal) {
      location.href = b.dataset.fhFallback;
      return;
    }
    dialog.className = "fh-dialog fh-root";
    dialog.setAttribute("aria-label", "Faculty profile");
    dialog.innerHTML =
      '<button class="fh-close" type="button">Close</button><div class="fh-dialog-content" aria-live="polite">Loading…</div>';
    document.body.append(dialog);
    dialog.querySelector(".fh-close").onclick = () => dialog.close();
    dialog.addEventListener(
      "close",
      () => {
        dialog.remove();
        b.focus();
      },
      { once: true },
    );
    dialog.showModal();
    dialog.querySelector(".fh-close").focus();
    try {
      dialog.querySelector(".fh-dialog-content").innerHTML = await load(
        b.dataset.fhUrl,
      );
    } catch {
      dialog.querySelector(".fh-dialog-content").textContent =
        "Profile unavailable. Use Full profile instead.";
    }
  });
})();
