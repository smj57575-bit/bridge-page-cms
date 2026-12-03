/* 관리자 화면 동작
   반복 입력 · 확인 창 · URL 복사 · 색상 동기화 · 글자수(권장 범위) · 저장 안 된 변경 알림
   목차 스크롤 추적 · 미리보기 탭/크기 · 검색·공유 미리보기 실시간 반영 · 이미지 선택 미리보기 · 토스트 */
(function () {
  "use strict";
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };

  /* ---------- 토스트: 3초 뒤 사라짐 (오류는 읽을 시간을 주려고 10초 · 누르면 바로 닫힘) ---------- */
  $$("[data-toast]").forEach(function (t) {
    function hide() { t.classList.add("is-hide"); setTimeout(function () { if (t.parentNode) t.parentNode.removeChild(t); }, 400); }
    setTimeout(hide, t.classList.contains("is-error") ? 10000 : 3200);
    t.addEventListener("click", hide);
  });

  /* ---------- 글자수: data-rec="최소,권장최대" ---------- */
  function wireCount(input) {
    if (input._count) return;
    var rec = (input.getAttribute("data-rec") || "0,0").split(",").map(Number);
    var out = document.createElement("span"); out.className = "count"; out.setAttribute("aria-hidden", "true");
    var field = input.closest(".field"); if (!field) return;
    field.appendChild(out); input._count = out;
    function up() {
      var n = input.value.length;
      out.textContent = n + (rec[1] ? " / " + rec[1] : "");
      out.classList.toggle("is-over", rec[1] > 0 && n > rec[1]);
      out.classList.toggle("is-good", rec[0] > 0 && n >= rec[0] && n <= rec[1]);
    }
    input.addEventListener("input", up); up();
  }
  $$("[data-rec]").forEach(wireCount);

  /* ---------- 반복 입력 (나중에 추가된 스키마 블록 안의 반복 입력도 같은 함수로 연결) ---------- */
  function wireRp(box) {
    if (box._rp) return; box._rp = true;
    var rows = $(".rp-rows", box), tpl = $("template", box), add = $("[data-add]", box), cnt = $("[data-rp-count]", box);
    var max = Number(box.getAttribute("data-max")) || 99;
    function sync() {
      $$(".rp-row", rows).forEach(function (r, i) { var b = $("[data-rp-index]", r); if (b) b.textContent = i + 1; });
      add.disabled = rows.children.length >= max;
      if (cnt) cnt.textContent = "(" + rows.children.length + " / " + max + ")";
      markDirty();
    }
    add.addEventListener("click", function () {
      if (rows.children.length >= max) return;
      rows.appendChild(tpl.content.cloneNode(true));
      var row = rows.lastElementChild;
      $$("[data-rec]", row).forEach(wireCount);
      var first = $("input, textarea", row); if (first) first.focus();
      sync();
    });
    rows.addEventListener("click", function (e) {
      var row = e.target.closest(".rp-row"); if (!row) return;
      if (e.target.closest("[data-remove]")) {
        var filled = $$("input, textarea", row).some(function (i) { return i.value.trim() !== ""; });
        if (filled && !window.confirm("이 항목을 삭제할까요? 저장해야 반영돼요.")) return;
        row.remove(); sync();
      }
      var mv = e.target.closest("[data-move]");
      if (mv) {
        if (mv.getAttribute("data-move") === "-1" && row.previousElementSibling) rows.insertBefore(row, row.previousElementSibling);
        if (mv.getAttribute("data-move") === "1" && row.nextElementSibling) rows.insertBefore(row.nextElementSibling, row);
        mv.focus(); sync();
      }
    });
    add.disabled = rows.children.length >= max;
    if (cnt) cnt.textContent = "(" + rows.children.length + " / " + max + ")";
  }
  $$(".rp").forEach(wireRp);

  /* ---------- 저장 안 된 변경 ---------- */
  var dirty = false, form = $("form[data-dirty]"), bar = $(".savebar");
  function markDirty() {
    if (!form || dirty) return;
    dirty = true;
    if (bar) { bar.classList.add("is-dirty"); $(".savebar-msg", bar).textContent = "저장하지 않은 변경사항이 있어요"; }
  }
  if (form) {
    form.addEventListener("input", markDirty);
    form.addEventListener("change", markDirty);
    form.addEventListener("submit", function () { dirty = false; var b = $(".savebar .btn.is-primary"); if (b) { b.disabled = true; b.textContent = "저장 중…"; } });
    window.addEventListener("beforeunload", function (e) { if (dirty) { e.preventDefault(); e.returnValue = ""; } });
  }

  /* ---------- 확인 창 ---------- */
  $$("form[data-confirm]").forEach(function (f) {
    f.addEventListener("submit", function (e) { if (!window.confirm(f.getAttribute("data-confirm"))) e.preventDefault(); else dirty = false; });
  });

  /* ---------- 목록 스위치: 바꾸면 바로 저장 (끌 때는 확인) ---------- */
  $$("form[data-autosubmit]").forEach(function (f) {
    var box = $("input[type=checkbox]", f);
    box.addEventListener("change", function () {
      var msg = f.getAttribute("data-off-confirm");
      if (!box.checked && msg && !window.confirm(msg)) { box.checked = true; return; }
      f.submit();
    });
  });

  /* ---------- 스키마 추가: 유형 고르기 → 입력 묶음 추가 · 빼기 ---------- */
  var sbBox = $("[data-sb-list]");
  if (sbBox) {
    var sbPick = $("[data-sb-pick]"), sbAdd = $("[data-sb-add]"), sbEmpty = $("[data-sb-empty]"), sbSeq = 0;
    var sbMax = Number(sbBox.getAttribute("data-max")) || 10;
    var sbSync = function () {
      var n = $$("[data-sb]", sbBox).length;
      if (sbEmpty) sbEmpty.hidden = n > 0;
      sbAdd.disabled = n >= sbMax || !sbPick.value;
    };
    sbPick.addEventListener("change", sbSync);
    sbAdd.addEventListener("click", function () {
      var tpl = $('template[data-sb-tpl="' + sbPick.value + '"]'); if (!tpl) return;
      var key = "n" + Date.now().toString(36) + (sbSeq++);
      sbBox.insertAdjacentHTML("beforeend", tpl.innerHTML.replace(/__B__/g, key));
      var block = sbBox.lastElementChild;
      $$(".rp", block).forEach(wireRp);
      $$("[data-rec]", block).forEach(wireCount);
      sbPick.value = ""; sbSync(); markDirty();
      block.scrollIntoView({ behavior: "smooth", block: "center" });
      var first = $("input:not([type=hidden]), textarea", block); if (first) first.focus({ preventScroll: true });
    });
    sbBox.addEventListener("click", function (e) {
      var btn = e.target.closest("[data-sb-remove]"); if (!btn) return;
      var block = btn.closest("[data-sb]");
      if (!window.confirm("‘" + block.getAttribute("data-sb") + "’ 스키마를 뺄까요? 저장해야 반영돼요.")) return;
      sbBox.removeChild(block); sbSync(); markDirty();
    });
    sbSync();
  }

  /* ---------- JSON-LD 직접 작성: 예시 넣기 · 입력 중 형식 검사 ---------- */
  $$("[data-schema-sample]").forEach(function (b) {
    b.addEventListener("click", function () {
      var ta = document.getElementById(b.getAttribute("data-schema-sample"));
      if (ta.value.trim() && !window.confirm("지금 작성한 내용을 예시로 바꿀까요?")) return;
      ta.value = b.getAttribute("data-sample"); ta.dispatchEvent(new Event("input", { bubbles: true })); ta.focus();
    });
  });
  $$("textarea[data-json]").forEach(function (ta) {
    var out = document.getElementById(ta.getAttribute("data-json"));
    function check() {
      var v = ta.value.trim().replace(/^<script[^>]*>|<\/script>$/gi, "").trim();
      if (!v) { out.textContent = ""; out.className = "json-state"; return; }
      try {
        var d = JSON.parse(v), list = d && d["@graph"] ? d["@graph"] : (Array.isArray(d) ? d : [d]);
        var bad = list.filter(function (n) { return !n || typeof n !== "object" || Array.isArray(n) || !n["@type"]; }).length;
        out.textContent = bad ? "\"@type\" 이 없는 항목이 " + bad + "개 있어요" : "형식 OK · " + list.map(function (n) { return n["@type"]; }).join(", ");
        out.className = "json-state " + (bad ? "is-error" : "is-ok");
      } catch (e) { out.textContent = "JSON 형식 오류: " + e.message; out.className = "json-state is-error"; }
    }
    ta.addEventListener("input", check); check();
  });

  /* ---------- URL 복사 ---------- */
  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-copy]"); if (!b) return;
    var text = b.getAttribute("data-copy"), label = $("span", b) || b, old = label.textContent;
    function done() { label.textContent = "복사했어요"; setTimeout(function () { label.textContent = old; }, 1500); }
    if (navigator.clipboard) navigator.clipboard.writeText(text).then(done, function () { window.prompt("주소를 복사하세요", text); });
    else window.prompt("주소를 복사하세요", text);
  });

  /* ---------- 색상 ---------- */
  $$("[data-sync]").forEach(function (picker) {
    var input = document.getElementById(picker.getAttribute("data-sync"));
    picker.addEventListener("input", function () { input.value = picker.value.toUpperCase(); markDirty(); });
    input.addEventListener("input", function () { if (/^#[0-9a-fA-F]{6}$/.test(input.value)) picker.value = input.value; });
  });

  /* ---------- 체크박스로 영역 열고 닫기 ---------- */
  $$("[data-toggle]").forEach(function (c) {
    var target = $(c.getAttribute("data-toggle"));
    var inv = c.hasAttribute("data-toggle-invert");
    function up() { target.hidden = inv ? c.checked : !c.checked; }
    c.addEventListener("change", up); up();
  });

  /* ---------- 점검 항목 → 해당 입력칸으로 이동 ---------- */
  document.addEventListener("click", function (e) {
    var a = e.target.closest("[data-jump]"); if (!a) return;
    var t = $(a.getAttribute("href")); if (!t) return;
    e.preventDefault();
    var d = t.closest("details"); if (d) d.open = true;   // 접힌 '고급' 영역 안이면 펼침
    t.scrollIntoView({ behavior: "instant", block: "center" });
    var f = t.matches("input, textarea, select") ? t : $("input, textarea, select", t);
    if (f) f.focus({ preventScroll: true });
  });

  /* ---------- 목차 스크롤 추적 ---------- */
  var toc = $$(".toc a");
  if (toc.length && "IntersectionObserver" in window) {
    var map = {};
    toc.forEach(function (a) { map[a.getAttribute("href").slice(1)] = a; });
    var io = new IntersectionObserver(function (es) {
      es.forEach(function (en) {
        if (en.isIntersecting) { toc.forEach(function (a) { a.classList.remove("is-active"); }); if (map[en.target.id]) map[en.target.id].classList.add("is-active"); }
      });
    }, { rootMargin: "-20% 0px -70% 0px" });
    Object.keys(map).forEach(function (id) { var s = document.getElementById(id); if (s) io.observe(s); });
  }

  /* ---------- 오른쪽 패널 탭 ---------- */
  $$("[role=tablist]").forEach(function (list) {
    var tabs = $$("[role=tab]", list);
    tabs.forEach(function (t) {
      t.addEventListener("click", function () {
        tabs.forEach(function (o) { var on = o === t; o.setAttribute("aria-selected", on ? "true" : "false"); document.getElementById(o.getAttribute("aria-controls")).hidden = !on; });
      });
    });
  });

  /* ---------- 실시간 미리보기: 입력칸 ↔ 페이지 영역 연결 ----------
     · 입력칸에 들어가면 미리보기가 그 영역으로 스크롤하고 파란 테두리로 강조, 위에 '지금 편집 중' 표시
     · 입력하는 즉시 미리보기 글자 반영(저장 전) · 카드 뒷면/FAQ 답변은 자동으로 뒤집거나 펼침
     · 미리보기에서 영역을 누르면 해당 입력칸으로 이동 */
  var lp = $("[data-lp]"), frame = $("#previewFrame");
  if (lp && frame) {
    var nowBox = $("[data-lp-now]"), nowLabel = $("[data-lp-label]");
    // name → 미리보기 대상. sel: 영역, sub: 글자를 바꿀 요소(반복 항목은 n번째), text: 입력 즉시 반영, hidden: 화면에 안 보이는 설정
    var MAP = {
      label: { hidden: "페이지 이름은 관리자 목록에서만 보여요" },
      slug: { hidden: "영문 주소는 페이지 주소(URL)에만 쓰여요" },
      life_stage_id: { hidden: "성과 분석 ID(라이프스테이지)는 성과 분석용이라 화면에 보이지 않아요" },
      sort_order: { hidden: "목록 순서는 관리자 목록에만 영향을 줘요" },
      hero_title: { sel: "#heroTitle", text: true, label: "첫 화면 · 제목" },
      hero_subtitle: { sel: ".hero-sub", text: true, label: "첫 화면 · 부제목" },
      image: { sel: ".hero-visual", label: "첫 화면 · 메인 이미지" },
      image_mobile: { sel: ".hero-visual", label: "첫 화면 · 모바일 이미지 (모바일 화면에서만)" },
      image_alt: { sel: ".hero-visual", label: "메인 이미지 · 대체텍스트 (눈에는 안 보이고 화면낭독기가 읽어요)" },
      image_title: { sel: ".hero-visual", label: "메인 이미지 · 마우스를 올리면 보이는 설명" },
      "cards[question][]": { sel: ".flip-card", sub: ".flip-q", text: true, flip: false, label: "질문 카드 {n} · 앞면 질문" },
      "cards[answer][]": { sel: ".flip-card", sub: ".back-a", text: true, flip: true, label: "질문 카드 {n} · 뒷면 답변" },
      "cards[conditions][]": { sel: ".flip-card", sub: ".back-cond", text: true, flip: true, label: "질문 카드 {n} · 뒷면 조건(작은 글씨)" },
      key_summary: { sel: ".summary", sub: ".summary p", text: true, label: "핵심 정보 요약" },
      "faqs[question][]": { sel: ".faq-item", sub: ".faq-q", text: true, open: true, label: "자주 묻는 질문 {n} · 질문" },
      "faqs[answer][]": { sel: ".faq-item", sub: ".faq-a", text: true, open: true, label: "자주 묻는 질문 {n} · 답변" },
      faq_schema: { sel: "#faqList", label: "FAQ 전체 · 검색·AI용 데이터(화면 모양은 같아요)" },
      seo_title: { hidden: "검색 결과 제목은 페이지 안에 보이지 않아요. 왼쪽 ‘검색 결과 미리보기’에서 확인하세요" },
      seo_description: { hidden: "검색 설명은 페이지 안에 보이지 않아요. 왼쪽 ‘검색 결과 미리보기’에서 확인하세요" },
      og_title: { hidden: "공유 제목은 카톡·SNS 공유 때만 보여요. 왼쪽 ‘공유 미리보기’에서 확인하세요" },
      og_description: { hidden: "공유 설명은 카톡·SNS 공유 때만 보여요" },
      canonical_url: { hidden: "대표 주소는 검색엔진만 읽는 설정이에요" },
      robots_index: { hidden: "검색 노출 설정은 검색엔진만 읽는 설정이에요" },
      schema_product: { hidden: "JSON-LD FinancialProduct는 검색엔진·AI만 읽는 데이터예요" },
      schema_category: { hidden: "보험 종류(category)는 검색엔진·AI만 읽는 데이터예요" },
      schema_description: { hidden: "상품 설명(description)은 검색엔진·AI만 읽는 데이터예요" },
      schema_keywords: { hidden: "키워드는 검색엔진·AI만 읽는 데이터예요" },
      schema_custom: { hidden: "직접 작성한 JSON-LD는 검색엔진·AI만 읽는 데이터예요" },
      notice_override: { sel: ".notice", label: "필수 유의사항" },
      notice_lines: { sel: ".notice-always", label: "필수 유의사항 · 항상 보이는 문구" },
      notice_conditional: { sel: ".notice-always", label: "필수 유의사항 · 추가 문구" },
      notice_expandable: { sel: ".notice", label: "필수 유의사항 · ‘펼치기’ 안 설명", expand: true },
      compliance_number: { sel: ".notice-approval", approval: true, label: "페이지 맨 아래 · 준법감시인 확인필 번호" },
      approval_number: { sel: ".notice-approval", approval: true, label: "페이지 맨 아래 · 협회 심의필 번호" },
      product_notice_lines: { sel: ".notice-always", label: "필수 유의사항 · 항상 보이는 문구" },
      product_notice_conditional: { sel: ".notice-always", label: "필수 유의사항 · 추가 문구" },
      product_notice_expandable: { sel: ".notice", label: "필수 유의사항 · ‘펼치기’ 안 설명", expand: true },
      // 공통 설정
      brand_logo: { sel: ".brand", label: "헤더 왼쪽 · CI 로고" },
      brand_name: { sel: ".brand", label: "헤더 · 브랜드명 (로고가 없을 때 글자로 보여요)" },
      brand_logo_alt: { sel: ".brand", label: "헤더 CI · 대체텍스트 (눈에는 안 보이고 화면낭독기가 읽어요)" },
      header_layout: { sel: ".site-header", label: "헤더 배치 (저장 후 반영)" },
      deposit_logo: { sel: ".notice-dp", label: "필수 유의사항 · 예금자보호 로고" },
      deposit_logo_alt: { sel: ".notice-dp", label: "예금자보호 로고 · 대체텍스트 (화면낭독기용)" },
      deposit_text: { sel: ".notice-dp", sub: ".notice-dp p", text: true, label: "필수 유의사항 · 예금자보호 문구" },
      common_notice: { sel: ".notice-always", label: "필수 유의사항 · 모든 상품 공통 문구" },
      site_url: { hidden: "기준 도메인은 canonical·og:url 등 메타 태그에만 쓰여요" },
      og_site_name: { hidden: "og:site_name은 카톡·SNS 공유 때만 보여요" },
      org_schema: { hidden: "JSON-LD Organization은 검색엔진·AI만 읽는 데이터예요" },
      org_url: { hidden: "Organization url은 검색엔진·AI만 읽는 데이터예요" },
      org_legal_name: { hidden: "법인명(legalName)은 검색엔진·AI만 읽는 데이터예요" },
      org_same_as: { hidden: "공식 채널(sameAs)은 검색엔진·AI만 읽는 데이터예요" },
      org_phone: { hidden: "고객센터(contactPoint)는 검색엔진·AI만 읽는 데이터예요" },
      website_schema: { hidden: "JSON-LD WebSite는 검색엔진·AI만 읽는 데이터예요" },
      default_product: { hidden: "기본 상품은 주소에 상품이 없을 때 어떤 페이지를 보여줄지 정해요" },
      gtm_id: { hidden: "GTM ID는 성과 측정용이라 화면에 보이지 않아요" },
      allowed_utm: { hidden: "utm 목록은 계산 버튼 주소 뒤에 붙는 값이라 화면에 보이지 않아요" },
      // 상품 설정
      product_name: { sel: ".product-name", text: true, also: ".eyebrow", label: "헤더 오른쪽 상품명 · 첫 화면 라벨" },
      product_slug: { hidden: "상품 영문 주소는 페이지 주소(URL)에만 쓰여요" },
      theme_color: { sel: ".hero-band", color: true, label: "포인트 컬러 · 첫 화면 배경·질문 번호·카드 뒷면" },
      calculation_url: { sel: ".cta-top", label: "계산 버튼 4곳의 이동 주소" },
      reviews_enabled: { sel: ".reviews", label: "가입 후기 영역 (끄면 저장 후 사라져요)" },
      show_reviews: { sel: ".reviews", label: "가입 후기 · 이 페이지 표시 (끄면 저장 후 사라져요)" },
      reviews_title: { sel: "#reviewsTitle", text: true, label: "가입 후기 · 섹션 제목" },
      reviews_as_of: { sel: ".reviews-note", note: true, label: "가입 후기 · 안내문 기준일" },
      reviews_note: { sel: ".reviews-note", note: true, label: "가입 후기 · 안내문" },
      reviews_autoplay: { sel: ".reviews-stage", label: "가입 후기 · 자동 흐름 (저장 후 반영)" },
      reviews_speed: { sel: ".reviews-stage", label: "가입 후기 · 흐르는 속도 (저장 후 반영)" },
      "reviews[body][]": { sel: ".rv-list:not(.rv-clone) .rv-item", sub: ".rv-text", text: true, label: "가입 후기 {n}", pause: true },
      "reviews[meta][]": { sel: ".rv-list:not(.rv-clone) .rv-item", sub: ".rv-meta", text: true, label: "가입 후기 {n} · 작성자 정보", pause: true }
    };
    var doc = null, cur = null;
    function idx(input) {   // 반복 입력이면 몇 번째 행인지
      var row = input.closest(".rp-row");
      return row ? $$(".rp-row", row.parentElement).indexOf(row) : 0;
    }
    function setNow(text, mode) {
      nowLabel.textContent = text;
      nowBox.classList.toggle("is-on", mode === "on");
      nowBox.classList.toggle("is-hidden-area", mode === "hidden");
    }
    // 미리보기(iframe) 안에서만 스크롤 — scrollIntoView 는 바깥 관리자 화면까지 움직여서 쓰지 않음
    function frameScroll(el) {
      var w = doc.defaultView, r = el.getBoundingClientRect();
      var top = r.top + w.scrollY - Math.max(0, (w.innerHeight - r.height) / 2);
      w.scrollTo({ top: Math.max(0, top), behavior: "instant" });
    }
    function clearMark() { if (doc) $$(".lp-mark", doc).forEach(function (n) { n.classList.remove("lp-mark"); }); }
    function target(name, n) {
      var m = MAP[name]; if (!m || !doc || !m.sel) return null;
      var list = $$(m.sel, doc);
      return /\[\]$/.test(name) && !m.all ? list[n] || null : list[0] || null;
    }
    function show(input) {
      var name = input.name; if (!name) return;
      if (/^(.+)_remove$/.test(name)) name = name.replace(/_remove$/, "");
      var m = MAP[name]; if (!m) return;
      $$(".is-editing").forEach(function (n) { n.classList.remove("is-editing"); });
      var holder = input.closest(".rp-row") || input.closest(".field") || input.closest(".switch-row"); if (holder) holder.classList.add("is-editing");
      var n = idx(input), label = (m.label || "").replace("{n}", n + 1);
      if (m.hidden) { clearMark(); setNow(m.hidden, "hidden"); return; }
      if (!doc) return;
      var el = target(name, n);
      if (!el) { clearMark(); setNow(label + " — 저장하면 미리보기에 추가돼요", "hidden"); return; }
      // 카드 뒤집기/FAQ 펼치기
      $$(".flip-card.is-flipped", doc).forEach(function (c) { if (c !== el || !m.flip) c.classList.remove("is-flipped"); });
      if (m.flip && m.all) $$(".flip-card", doc).forEach(function (c) { c.classList.add("is-flipped"); });
      if (m.flip && !m.all) el.classList.add("is-flipped");
      if (m.open && el.tagName === "DETAILS") el.open = true;
      if (m.expand) { var more = $("#noticeMore", doc); if (more) more.hidden = false; }
      if (m.pause) { var tr = $("#rvTrack", doc); if (tr) tr.classList.add("is-static"); }
      clearMark(); el.classList.add("lp-mark");
      frameScroll(el);
      cur = el;
      setNow("지금 편집 중 · " + label, "on");
    }
    function live(input) {
      var name = input.name, m = MAP[name]; if (!m || !doc) return;
      if (m.color && /^#[0-9a-fA-F]{6}$/.test(input.value)) {
        var c = input.value, st = doc.documentElement.style;
        st.setProperty("--accent", c);
        [["--accent-tint-5", 5], ["--accent-tint-10", 10], ["--accent-tint-20", 20], ["--accent-border", 28]].forEach(function (p) { st.setProperty(p[0], "color-mix(in srgb, " + c + " " + p[1] + "%, white)"); });
        st.setProperty("--accent-text", "color-mix(in srgb, " + c + " 70%, black)");
        return;
      }
      if (m.approval) {   // 맨 아래 번호: 확인필 + 심의필
        var ap = $(".notice-approval", doc); if (!ap) return;
        var vals = ["f-compliance_number", "f-approval_number"].map(function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ""; }).filter(Boolean);
        ap.innerHTML = ""; vals.forEach(function (v) { var sp = doc.createElement("span"); sp.textContent = v; ap.appendChild(sp); });
        return;
      }
      if (m.note) {   // 안내문: {상품명}·{기준일} 치환해서 반영
        var noteEl = $(".reviews-note", doc), tplEl = document.getElementById("f-reviews_note"), dateEl = document.getElementById("f-reviews_as_of");
        var pn = document.getElementById("f-product_name"), pname = pn ? pn.value : (($(".product-name", doc) || {}).textContent || "");
        if (noteEl && tplEl) noteEl.textContent = tplEl.value.split("{상품명}").join(pname).split("{기준일}").join((dateEl && dateEl.value) || "-");
        return;
      }
      if (!m.text) return;
      var n = idx(input), base = target(name, n); if (!base) return;
      var nodes = m.sub ? (m.all ? $$(m.sub, doc) : [base.matches(m.sub) ? base : base.querySelector(m.sub)]) : [base];
      if (m.also) nodes = nodes.concat($$(m.also, doc));
      var val = input.value;
      if (name === "cta_card") val = val.replace(/\r/g, "");
      if (!val && input.placeholder && /^(cta_|product_name)/.test(name)) val = input.placeholder;
      nodes.forEach(function (node) { if (node) { node.innerText = val; node.classList.remove("ph"); } });
    }
    // 미리보기 안에서 영역 클릭 → 입력칸으로
    var CLICK = [
      ["#heroTitle", "#f-hero_title"], [".hero-sub", "#f-hero_subtitle"], [".hero-visual", "#f-image"],
      [".summary", "#f-key_summary"],
      [".notice-approval", "#f-compliance_number"], [".notice-dp", "#f-deposit_text, #common-notice-link"],
      [".notice-always", "#f-product_notice_lines, #f-notice_lines, #f-common_notice"], [".notice", "#sec-notice"],
      [".brand", "#f-brand_logo, #f-brand_name"], [".product-name", "#f-product_name"], [".eyebrow", "#f-product_name"],
      [".cta-top", "#f-calculation_url"], [".float-cta", "#common-cta-link"],
      ["#reviewsTitle", "#f-reviews_title"], [".reviews-note", "#f-reviews_note"], [".rv-toggle", "#f-reviews_autoplay"]
    ];
    function reveal(t) {   // 숨김 영역(스위치로 열리는 곳)·접힌 details 안이면 열어 준다
      var d = t.closest("details"); if (d) d.open = true;
      var h = t.closest("[hidden]");
      while (h) {
        var sw = $('[data-toggle="#' + h.id + '"]');
        if (sw) { sw.checked = !sw.hasAttribute("data-toggle-invert"); sw.dispatchEvent(new Event("change", { bubbles: true })); }
        h.hidden = false;   // 스위치가 없거나 반응하지 않아도 무한 반복하지 않게
        h = t.closest("[hidden]");
      }
    }
    function jumpTo(selector) {
      var t = $(selector); if (!t) return false;
      reveal(t);
      var d = t.closest("details"); if (d) d.open = true;
      t.scrollIntoView({ behavior: "instant", block: "center" });
      var f = t.matches("input, textarea, select") ? t : $("input, textarea, select", t);
      (f || t).focus({ preventScroll: true });
      if (f) { show(f); var holder = f.closest(".field") || f.closest(".rp-row"); if (holder) { holder.classList.remove("is-flash"); void holder.offsetWidth; holder.classList.add("is-flash"); } }
      return true;
    }
    function onFrameLoad() {
      try { doc = frame.contentDocument; } catch (e) { doc = null; }
      if (!doc) return;
      var bar = $(".devbar", doc); if (bar) bar.remove();
      var hdr = $(".site-header", doc); if (hdr) hdr.style.top = "0";
      var st = doc.createElement("style");
      st.textContent = ".lp-mark{outline:3px solid #3182F6!important;outline-offset:4px;border-radius:14px;box-shadow:0 0 0 9999px rgba(15,23,42,.18)!important;z-index:45;transition:outline-color .2s}.lp-mark:not(.float-cta){position:relative}"
        + ".lp-hover{outline:2px dashed #3182F6!important;outline-offset:3px;border-radius:12px;cursor:pointer}"
        + ".is-preview [data-cta-no]::after{display:none}";
      doc.head.appendChild(st);
      // 저장 전 입력값을 다시 반영(PC/모바일 전환·새로고침 후에도)
      $$("form[data-dirty] input, form[data-dirty] textarea").forEach(function (i) { if (i.dataset.lpTouched) live(i); });
      doc.addEventListener("mouseover", function (e) { var h = hit(e.target); $$(".lp-hover", doc).forEach(function (n) { if (n !== (h && h.el)) n.classList.remove("lp-hover"); }); if (h) h.el.classList.add("lp-hover"); });
      doc.addEventListener("click", function (e) {
        var a = e.target.closest("a[href]"); if (a) e.preventDefault();   // 미리보기 안에서는 다른 페이지로 이동하지 않음
        var h = hit(e.target); if (!h) return;
        e.preventDefault(); e.stopPropagation();
        jumpTo(h.to);
      }, true);
    }
    function hit(node) {
      if (!node || !node.closest) return null;
      var card = node.closest(".flip-card");
      if (card && $("[name='cards[question][]']")) {
        var n = $$(".flip-card", doc).indexOf(card), rows = $$("#sec-cards .rp-row");
        var inBack = !!node.closest(".face.back");
        if (rows[n]) return { el: card, to: "#sec-cards .rp-row:nth-child(" + (n + 1) + ") " + (inBack ? "textarea" : "input") };
      }
      var faq = node.closest(".faq-item");
      if (faq && $("[name='faqs[question][]']")) { var k = $$(".faq-item", doc).indexOf(faq); return { el: faq, to: "#sec-faq .rp-row:nth-child(" + (k + 1) + ") input" }; }
      var rv = node.closest(".rv-item");
      if (rv && $("[name='reviews[body][]']")) { var r = $$(".rv-list:not(.rv-clone) .rv-item", doc).indexOf(rv); if (r >= 0) return { el: rv, to: "#sec-reviews .rp-row:nth-child(" + (r + 1) + ") input" }; }
      for (var i = 0; i < CLICK.length; i++) {
        var el = node.closest(CLICK[i][0]);
        if (el) { var to = CLICK[i][1].split(", ").filter(function (s) { return $(s); })[0]; if (to) return { el: el, to: to }; }
      }
      return null;
    }
    frame.addEventListener("load", onFrameLoad);
    if (frame.contentDocument && frame.contentDocument.readyState === "complete") onFrameLoad();

    document.addEventListener("focusin", function (e) { if (e.target.closest("form[data-dirty]") && e.target.name) show(e.target); });
    document.addEventListener("input", function (e) { if (e.target.closest("form[data-dirty]") && e.target.name) { e.target.dataset.lpTouched = "1"; live(e.target); } });
    document.addEventListener("change", function (e) { if (["checkbox", "radio", "file", "color"].indexOf(e.target.type) >= 0) show(e.target); });
    // 색상 선택기(이름 없음) → 텍스트 칸 값으로 반영
    $$("[data-sync]").forEach(function (p) { p.addEventListener("input", function () { var t = document.getElementById(p.getAttribute("data-sync")); t.dataset.lpTouched = "1"; live(t); show(t); }); });
    // 오브제 이미지를 고르면 미리보기에도 바로
    $$("[data-img-input]").forEach(function (inp) {
      inp.addEventListener("change", function () {
        var f = inp.files && inp.files[0]; if (!f || !doc) return;
        var nm = inp.getAttribute("data-img-input"), img = $(".hero-visual img", doc);
        if ((nm === "image" || nm === "image_mobile") && img) { img.src = URL.createObjectURL(f); var src = $(".hero-visual source", doc); if (src && nm === "image_mobile") src.srcset = img.src; }
      });
    });

    // 모바일/PC 전환: 패널 폭에 맞춰 축소
    function fit(w) {
      var box = frame.parentElement, scale = Math.min(1, (box.clientWidth - 2) / w);
      frame.style.width = w + "px";
      frame.style.height = (box.clientHeight / scale) + "px";
      frame.style.transform = scale < 1 ? "scale(" + scale + ")" : "";
    }
    var curW = 390;
    $$("[data-frame]").forEach(function (b) {
      b.addEventListener("click", function () {
        $$("[data-frame]").forEach(function (o) { o.setAttribute("aria-pressed", o === b ? "true" : "false"); });
        curW = Number(b.getAttribute("data-frame")); fit(curW);
        if (cur && doc) setTimeout(function () { frameScroll(cur); }, 100);
      });
    });
    window.addEventListener("resize", function () { fit(curW); });
    fit(curW);
  }

  /* ---------- 검색·공유 미리보기 실시간 ---------- */
  var serp = $("[data-serp]");
  if (serp) {
    var get = function (id) { var el = document.getElementById(id); return el ? el.value.trim() : ""; };
    var isPh = function (s) { return /^\[[^\]]*\]$/.test(s); };
    var auto = serp.getAttribute("data-auto-title"), autoDesc = function () { var s = get("f-hero_subtitle"); return isPh(s) ? "" : s; };
    function render() {
      var heroT = get("f-hero_title");
      var t = get("f-seo_title") || ((heroT && !isPh(heroT) ? heroT + " | " : "") + auto);
      var d = get("f-seo_description") || autoDesc() || "검색 설명이 비어 있어요";
      $("[data-serp-title]").textContent = t;
      $("[data-serp-desc]").textContent = d;
      $("[data-share-title]").textContent = get("f-og_title") || t;
      $("[data-share-desc]").textContent = get("f-og_description") || d;
    }
    ["f-seo_title", "f-seo_description", "f-og_title", "f-og_description", "f-hero_title", "f-hero_subtitle"].forEach(function (id) {
      var el = document.getElementById(id); if (el) el.addEventListener("input", render);
    });
    render();
  }

  /* ---------- 이미지 선택 즉시 미리보기 ---------- */
  $$("[data-img-input]").forEach(function (input) {
    input.addEventListener("change", function () {
      var name = input.getAttribute("data-img-input"), f = input.files && input.files[0];
      var label = $('[data-img-name="' + name + '"]');
      if (!f) return;
      if (label) label.textContent = f.name + " · " + Math.round(f.size / 1024) + "KB (저장하면 올라가요)";
      if (f.size > 2 * 1024 * 1024 && label) label.textContent = "2MB를 넘어서 올릴 수 없어요: " + f.name;
      var url = URL.createObjectURL(f), cur = $('[data-img-preview="' + name + '"]');
      var img = document.createElement("img"); img.src = url; img.alt = ""; img.setAttribute("data-img-preview", name);
      if (cur) cur.replaceWith(img);
      if (name === "og_image") { var s = $(".share-img"); if (s) { s.style.backgroundImage = "url(" + url + ")"; s.textContent = ""; } }
    });
  });
})();

/* ---------- 자동 채우기: 이미 쓴 내용(제목·요약·카드·FAQ·상품명)으로 빈 메타·구조화 데이터 칸에 초안 ----------
   규칙 기반(AI 없음) · 화면에 실제로 있는 말만 조합 · 비어 있는 칸만 채움 · 저장은 사람이 직접 */
(function () {
  var btns = document.querySelectorAll("[data-autofill]");
  if (!btns.length) return;
  var form = btns[0].closest("form");
  function val(name) { var el = form && form.querySelector('[name="' + name + '"]'); return el ? el.value.trim() : ""; }
  function vals(name) { return Array.prototype.map.call(form.querySelectorAll('[name="' + name + '"]'), function (el) { return el.value.trim(); }).filter(Boolean); }
  function clean(s) { return String(s || "").replace(/\[[^\]]*\]/g, "").replace(/\s+/g, " ").trim(); }   // [추후 제공] 같은 자리표시 제외
  function hasBatchim(word) { var c = word.charCodeAt(word.length - 1); return c >= 0xAC00 && c <= 0xD7A3 && (c - 0xAC00) % 28 !== 0; }

  // 상품명 → 보험 종류: "e암보험(비갱신형) 무배당" → "암보험"
  function category() {
    var m = clean(val("product_name")).match(/([가-힣A-Za-z]*보험)/);
    return m ? m[1].replace(/^[eE](?=[가-힣])/, "") : "";
  }
  // 상품 기본 이름: 괄호·무배당 제외 "e암보험"
  function productBase() { return clean(val("product_name")).replace(/\(.*?\)/g, "").replace(/무배당|유배당/g, "").trim(); }

  // 카드·FAQ 질문에서 주제어 뽑기: 조사·어미를 떼고, 흔한 말은 빼고, 자주 나온 순
  var STOP = "무슨 어떤 어떻게 왜 뭐 뭐가 뭐예요 무엇 의미 의미예요 뜻 뜻이에요 거예요 건가요 있나요 하나요 되나요 될까요 않을까요 할까요 좋을까요 정하면 받는 못 경우 경우도 보험은 보험 처음인데 처음 복잡하진 차이 뭐부터 알아봐야 이 그 저 것 수 더 잘 꼭 다른 같은 가입 가입은 가입할 때".split(" ");
  function topics() {
    var qs = vals("cards[question][]").concat(vals("faqs[question][]")).map(clean);
    var count = {}, order = [];
    qs.forEach(function (q) {
      q.replace(/[?？!.,·()]/g, " ").split(/\s+/).forEach(function (w) {
        if (/(요|까|면|데|죠|니|다|지)$/.test(w)) return;   // 동사·형용사(달라요, 정해지나요, 좋을까요)는 주제어가 아님
        w = w.replace(/(이에요|예요|인가요|이란|란|이나|에서|으로|로|이랑|랑|한테|께|과|와|은|는|이|가|을|를|도|의|에|만)$/, "");
        if (w.length < 2 || !/[가-힣]/.test(w) || STOP.indexOf(w) >= 0) return;
        if (!count[w]) { count[w] = 0; order.push(w); }
        count[w]++;
      });
    });
    return order.sort(function (a, b) { return (count[b] - count[a]) || (b.length - a.length); }).slice(0, 5);
  }

  function visibleText() {
    return [val("product_name"), val("hero_title"), val("hero_subtitle"), val("key_summary")]
      .concat(vals("cards[question][]"), vals("cards[answer][]"), vals("faqs[question][]"), vals("faqs[answer][]")).map(clean).join(" ").replace(/\s+/g, "");
  }
  function firstAnswer() { var a = vals("cards[answer][]").concat(vals("faqs[answer][]")).map(clean).filter(Boolean)[0] || ""; return ((a.match(/[^.!?]+[.!?]?/) || [""])[0]).trim().replace(/[.。]+$/, ""); }

  function description(brand) {
    var name = clean(val("product_name"));
    var fa = firstAnswer();
    var sum = clean(val("key_summary")) || (fa ? brand + " " + name + " 안내: " + fa : brand + " " + name + " 상품을 쉽게 알려 드려요");
    sum = sum.replace(/[.。]+$/, "") + ".";
    var t = topics().filter(function (w) { return sum.indexOf(w) < 0; });
    var tail = "가입 전 약관을 꼭 확인하세요.";
    function build(n) {
      var mid = "";
      if (n > 0 && t.length) { var list = t.slice(0, n), last = list[list.length - 1]; mid = " " + list.join(", ") + (hasBatchim(last) ? "을" : "를") + " 쉽게 풀었어요."; }
      return sum + mid + " " + tail;
    }
    var out = build(3);
    for (var n = 3; n >= 0 && out.length > 110; n--) out = build(n);   // 너무 길면 주제어를 줄임
    if (out.length < 80) out = out.replace(tail, "보험료는 계산하기에서 바로 확인할 수 있어요. " + tail);   // 너무 짧으면 안내 한 문장 추가
    return out;
  }

  // 문장을 n자 안으로: 문장 단위로 자르고, 그래도 길면 단어 단위로 자름
  function fit(text, n) {
    text = clean(text); if (text.length <= n) return text;
    var parts = text.match(/[^.!?]+[.!?]?/g) || [text], out = "";
    for (var i = 0; i < parts.length; i++) { var next = (out + " " + parts[i].trim()).trim(); if (next.length > n) break; out = next; }
    if (out) return out;
    out = text.slice(0, n - 1); return out.slice(0, out.lastIndexOf(" ") > n / 2 ? out.lastIndexOf(" ") : out.length) + "…";
  }
  function heroTitle() { return clean(val("hero_title")); }
  // 검색 결과 제목(60자 안): 제목 | 상품명 | 브랜드 → 길면 제목 | 브랜드 → 그래도 길면 제목만
  function seoTitle(brand) {
    var h = heroTitle(), base = productBase();
    if (!h) return base && brand ? base + " | " + brand : "";
    var c = [h + " | " + base + " | " + brand, h + " | " + brand, h];
    for (var i = 0; i < c.length; i++) if (c[i].length <= 60) return c[i];
    return fit(h, 60);
  }
  // 공유 제목(40자 권장): 카톡 미리보기는 짧을수록 좋아서 제목 위주
  function ogTitle(brand) {
    var h = heroTitle(), base = productBase();
    if (h && h.length <= 40) return h;
    if (base) return fit(base + " | " + brand, 40);
    return fit(h, 40);
  }
  // 공유 설명(80자 권장): 핵심 요약을 우선, 없으면 부제목
  function ogDesc(brand) {
    var t = clean(val("key_summary")) || clean(val("hero_subtitle"));
    return t ? fit(t.replace(/[.。]+$/, "") + ".", 80) : fit(val("seo_description") || description(brand), 80);
  }
  // 구조화 데이터 상품 설명(150자 권장): 핵심 요약 + 첫 카드 답변의 첫 문장(화면에 있는 사실만)
  function productDesc() {
    var sum = clean(val("key_summary")).replace(/[.。]+$/, "");
    if (!sum) return fit(val("seo_description") || description(arguments[0] || ""), 150);
    sum += ".";
    var ans = vals("cards[answer][]").map(clean).filter(Boolean)[0] || "";
    var first = (ans.match(/[^.!?]+[.!?]?/) || [""])[0].trim().replace(/[.。]+$/, "");
    var out = first && (sum + " " + first + ".").length <= 150 ? sum + " " + first + "." : sum;
    return out;
  }

  function keywords() {
    var brand = arguments[0] || "", cat = category(), base = productBase();
    var list = [base, cat].concat(topics());
    if (list.filter(Boolean).length < 4) list = list.concat([brand && cat ? brand + " " + cat : "", brand && base ? brand + " " + base : ""]);
    var seen = {};
    var vis = visibleText();
    return list.filter(function (w) {
      if (!w || seen[w]) return false; seen[w] = 1;
      return w.split(/\s+/).every(function (part) { return vis.indexOf(part) >= 0; });   // 본문에 없는 말은 제외
    }).slice(0, 6).join(", ");
  }

  function fill(name, text, filled) {
    var el = form.querySelector('[name="' + name + '"]');
    if (!el || el.value.trim() !== "" || !text) return;
    el.value = text;
    el.dispatchEvent(new Event("input", { bubbles: true }));   // 글자수·미리보기·저장 안 함 표시 갱신
    var f = el.closest(".field"); if (f) { f.classList.add("is-autofilled"); setTimeout(function () { f.classList.toggle("is-autofilled", false); }, 4000); }
    var d = el.closest("details"); if (d) d.open = true;   // 접힌 묶음 안에 채웠으면 열어서 보여 줌
    filled.push(name);
  }

  var LABEL = { seo_title: "title", seo_description: "meta description", og_title: "og:title", og_description: "og:description",
                schema_keywords: "핵심 키워드", schema_category: "보험 종류", schema_description: "상품 설명" };
  Array.prototype.forEach.call(btns, function (btn) {
    btn.addEventListener("click", function () {
      var brand = btn.getAttribute("data-brand") || "";
      var filled = [];
      // 검색·AI 정보 빈 칸을 한 번에 (설명을 먼저 만들어야 og·상품 설명이 그걸 이어받을 수 있음)
      fill("seo_title", seoTitle(brand), filled);
      fill("seo_description", description(brand), filled);
      fill("og_title", ogTitle(brand), filled);
      fill("og_description", ogDesc(brand), filled);
      fill("schema_category", category(), filled);
      fill("schema_keywords", keywords(brand), filled);
      fill("schema_description", productDesc(brand), filled);
      var text = filled.length ? filled.length + "칸 채웠어요 (" + filled.map(function (n) { return LABEL[n]; }).join(" · ") + ") · 확인 후 저장하세요" : "빈 칸이 없어요 · 다시 만들려면 칸을 비우고 누르세요";
      Array.prototype.forEach.call(document.querySelectorAll("[data-autofill-msg]"), function (msg) { msg.classList.toggle("is-done", filled.length > 0); msg.textContent = text; });
    });
  });
})();

/* ---------- 상품 영문 주소 잠금 해제 · 광고 주소 미리보기 ---------- */
(function () {
  document.querySelectorAll("[data-unlock]").forEach(function (b) {
    b.addEventListener("click", function () {
      var el = document.getElementById(b.getAttribute("data-unlock"));
      if (!el) return;
      if (!window.confirm("상품 영문 주소를 바꾸면 이 상품의 모든 페이지 광고 주소가 바뀌어요. 이미 집행 중인 광고는 연결이 끊겨요. 계속할까요?")) return;
      el.readOnly = false; el.removeAttribute("data-locked"); el.focus(); el.select();
      b.textContent = "변경 중"; b.disabled = true;
    });
  });
  var slug = document.getElementById("f-slug"), out = document.querySelector("[data-adurl-stage]");
  if (slug && out) slug.addEventListener("input", function () { out.textContent = slug.value || "…"; });
})();
