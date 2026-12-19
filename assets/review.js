(() => {
  const root = document.querySelector(".fhr");
  if (!root || !root.querySelector("#fhr-search")) return;
  const cards = Array.from(root.querySelectorAll(".fhr-card"));
  function filter() {
    const dept = root.querySelector("#fhr-dept").value;
    const leaders = root.querySelector("#fhr-view").value;
    const query = root.querySelector("#fhr-search").value.trim().toLowerCase();
    let n = 0;
    for (const card of cards) {
      card.hidden = !!(
        (dept && !JSON.parse(card.dataset.depts).includes(dept)) ||
        (leaders === "lead"
          ? card.dataset.lead !== "1"
          : leaders && card.dataset.collection !== leaders) ||
        !card.dataset.search.toLowerCase().includes(query)
      );
      if (!card.hidden) n++;
    }
    root.querySelector("#fhr-count").textContent =
      n === 1 ? "1 profile" : n + " profiles";
  }
  const views = root.querySelector("#fhr-view");
  function applyBookmark() {
    const value = new URLSearchParams(location.hash.slice(1)).get("fh-view");
    if (views && !views.closest("[hidden]") &&
        Array.from(views.options).some(option => option.value === value)) {
      views.value = value;
      filter();
    }
  }
  applyBookmark();
  window.addEventListener("hashchange", applyBookmark);
  root.addEventListener("input", filter);
  root.addEventListener("click", (e) => {
    const b = e.target.closest("button");
    if (!b) return;
    if (b.matches(".fhr-close")) return b.closest("dialog").close();
    if (!b.dataset.open) return;
    const dialog = document.getElementById(b.dataset.open);
    if (!dialog || !dialog.showModal) return b.parentElement.querySelector("a")?.click();
    const y = window.scrollY,
      body = document.body;
    const before = body.getAttribute("style");
    Object.assign(body.style, {
      position: "fixed",
      top: -y + "px",
      width: "100%",
    });
    dialog.addEventListener(
      "close",
      () => {
        if (before === null) body.removeAttribute("style");
        else body.setAttribute("style", before);
        window.scrollTo(0, y);
        b.focus({ preventScroll: true });
      },
      { once: true },
    );
    dialog.showModal();
    const content = dialog.querySelector(".fhr-dialog-body");
    if (content) content.scrollTop = 0;
  });
})();
// Profile accordions share one set of sections. Restore expanded content in non-accordion layouts.
(() => {
  const media=window.matchMedia('(max-width:767px)');
  const portfolios=Array.from(document.querySelectorAll('.fhr-v2 .fhr-portfolio'));
  function deviceChanged(){
    for(const profile of portfolios){
      const view=profile.classList.contains('fhr-full')?'full':'quick';
      const accordion=profile.classList.contains('fhr-'+view+'-'+(media.matches?'mobile':'desktop')+'-accordion');
      for(const section of profile.querySelectorAll('details.fhr-profile-section')) section.open=!accordion;
    }
  }
  deviceChanged();
  if(media.addEventListener) media.addEventListener('change',deviceChanged); else media.addListener(deviceChanged);
  document.addEventListener('click',e=>{
    if(e.target.closest('[data-fhr-print]')){
      const details=Array.from(document.querySelectorAll('.fhr-full details.fhr-profile-section'));
      const states=details.map(d=>d.open);details.forEach(d=>d.open=true);
      window.addEventListener('afterprint',()=>details.forEach((d,i)=>d.open=states[i]),{once:true});
      window.print();
    }
  });
})();
