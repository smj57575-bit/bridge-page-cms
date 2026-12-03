/* 브릿지페이지 동작 — 화면 내용은 서버(PHP)가 이미 그렸고, 여기서는 상호작용과 측정만 담당
   플립카드 · FAQ · 가입 후기 스크롤 · 유의사항 펼치기 · 데모 CTA 안내 · 이벤트(dataLayer + 자체 집계) */
(function () {
  "use strict";

  var body = document.body;
  var ctx = {
    product_id: body.getAttribute("data-product"),
    page_variant: body.getAttribute("data-variant"),
    life_stage_id: body.getAttribute("data-life-stage")
  };
  var trackOn = body.getAttribute("data-track") === "1";   // 관리자 미리보기는 집계하지 않음

  function $(sel, root) { return (root || document).querySelector(sel); }

  /* ---------- 측정 ---------- */
  var params = new URLSearchParams(window.location.search);
  function track(name, props) {
    props = props || {};
    var payload = Object.assign({ event: name }, ctx, props);
    try { window.dataLayer = window.dataLayer || []; window.dataLayer.push(payload); } catch (e) { /* 무시 */ }
    if (!trackOn) return;
    var map = { bridge_page_view: "page_view", bridge_cta_click: "cta_click", flip_card_open: "card_open", faq_open: "faq_open" };
    if (!map[name]) return;
    var fd = new FormData();
    fd.append("event", map[name]);
    fd.append("product_id", body.getAttribute("data-product-id"));
    fd.append("variant_id", body.getAttribute("data-variant-id"));
    fd.append("placement", props.placement || props.card_id || props.faq_id || "");
    ["utm_source", "utm_medium", "utm_campaign", "utm_content"].forEach(function (k) { fd.append(k, params.get(k) || ""); });
    try {
      if (navigator.sendBeacon) navigator.sendBeacon("/track.php", fd);
      else fetch("/track.php", { method: "POST", body: fd, keepalive: true });
    } catch (e) { /* 측정 실패가 화면에 영향 주지 않도록 */ }
  }

  /* ---------- CTA ---------- */
  var toastTimer;
  function toast(msg) {
    var t = $("#toast"); t.textContent = msg; t.classList.add("show");
    clearTimeout(toastTimer); toastTimer = setTimeout(function () { t.classList.remove("show"); }, 3200);
  }
  document.addEventListener("click", function (e) {
    var a = e.target.closest("[data-cta]");
    if (!a) return;
    track("bridge_cta_click", { placement: a.getAttribute("data-cta"), cta_no: Number(a.getAttribute("data-cta-no")), demo: !a.getAttribute("href") });
    if (!a.getAttribute("href")) { e.preventDefault(); toast("데모 상태입니다. 관리자에서 계산 URL을 설정하면 이동합니다."); }
  });
  document.addEventListener("keydown", function (e) {
    var a = e.target.closest && e.target.closest("[data-cta]");
    if (a && !a.getAttribute("href") && (e.key === "Enter" || e.key === " ")) { e.preventDefault(); a.click(); }
  });

  /* ---------- 플립카드 ---------- */
  Array.prototype.forEach.call(document.querySelectorAll(".flip-card"), function (wrap) {
    var id = wrap.getAttribute("data-card-id");
    var btn = $(".flip-btn", wrap), front = $(".face.front", wrap), back = $(".face.back", wrap), backBtn = $(".back-btn", wrap);
    function setFlipped(on) {
      wrap.classList.toggle("is-flipped", on);
      btn.setAttribute("aria-expanded", on ? "true" : "false");
      [on ? back : front].forEach(function (n) { n.removeAttribute("inert"); n.removeAttribute("aria-hidden"); });
      [on ? front : back].forEach(function (n) { n.setAttribute("inert", ""); n.setAttribute("aria-hidden", "true"); });
      track(on ? "flip_card_open" : "flip_card_close", { card_id: id });
      (on ? back : btn).focus({ preventScroll: true });
    }
    btn.addEventListener("click", function () { setFlipped(true); });
    backBtn.addEventListener("click", function () { setFlipped(false); });
    back.addEventListener("click", function (e) { if (!e.target.closest("a, button")) setFlipped(false); });
  });

  /* ---------- FAQ ---------- */
  Array.prototype.forEach.call(document.querySelectorAll(".faq-item"), function (d) {
    d.addEventListener("toggle", function () { if (d.open) track("faq_open", { faq_id: d.getAttribute("data-faq-id") }); });
  });

  /* ---------- 가입 후기(크레딧 스크롤) ---------- */
  var rv = { userPaused: false, inView: true, hover: false };
  var trackEl = $("#rvTrack"), rvBtn = $("#rvToggle"), vp = $("#rvViewport");
  function applyRv() { if (trackEl) trackEl.classList.toggle("is-paused", rv.userPaused || !rv.inView || rv.hover); }
  if (rvBtn) {
    rvBtn.addEventListener("click", function () {
      rv.userPaused = !rv.userPaused;
      rvBtn.setAttribute("aria-pressed", rv.userPaused ? "true" : "false");
      $(".rv-toggle-label", rvBtn).textContent = rvBtn.title = rv.userPaused ? "움직임 재생" : "움직임 멈춤";
      applyRv();
    });
    vp.addEventListener("mouseenter", function () { rv.hover = true; applyRv(); });
    vp.addEventListener("mouseleave", function () { rv.hover = false; applyRv(); });
    vp.addEventListener("touchstart", function () { rv.hover = true; applyRv(); }, { passive: true });
    vp.addEventListener("touchend", function () { rv.hover = false; applyRv(); });
    if ("IntersectionObserver" in window) {
      new IntersectionObserver(function (es) { rv.inView = es[0].isIntersecting; applyRv(); }, { threshold: 0.1 }).observe(vp);
    }
  }

  /* ---------- 유의사항 펼치기 ---------- */
  var tg = $("#noticeToggle");
  if (tg) tg.addEventListener("click", function () {
    var open = tg.getAttribute("aria-expanded") !== "true";
    tg.setAttribute("aria-expanded", open ? "true" : "false");
    $("#noticeMore").hidden = !open;
    $(".notice-toggle-label", tg).textContent = open ? "접기" : "펼치기";
  });

  track("bridge_page_view", {});
})();
