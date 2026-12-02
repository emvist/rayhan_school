/* রায়হান স্কুল এন্ড কলেজ — site scripts */
document.addEventListener('DOMContentLoaded', function () {
  var body = document.body;

  /* Mobile menu */
  var toggle = document.querySelector('.menu-toggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var open = body.classList.toggle('nav-open');
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
  document.querySelectorAll('.has-drop > button').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (window.innerWidth > 1020) return;
      var li = btn.parentElement;
      li.classList.toggle('open');
      btn.setAttribute('aria-expanded', li.classList.contains('open') ? 'true' : 'false');
    });
  });
  document.querySelectorAll('.main-nav a').forEach(function (a) {
    a.addEventListener('click', function () { body.classList.remove('nav-open'); });
  });

  /* Hero slider */
  var slides = document.querySelectorAll('.hero-slide');
  var dots = document.querySelectorAll('.hero-dots button');
  var caption = document.querySelector('.hero-caption');
  if (slides.length > 1) {
    var i = 0, timer;
    var show = function (n) {
      slides[i].classList.remove('is-active');
      if (dots[i]) dots[i].classList.remove('is-active');
      i = (n + slides.length) % slides.length;
      slides[i].classList.add('is-active');
      if (dots[i]) dots[i].classList.add('is-active');
      if (caption) caption.textContent = slides[i].dataset.caption || '';
    };
    var start = function () { timer = setInterval(function () { show(i + 1); }, 6000); };
    dots.forEach(function (d, n) {
      d.addEventListener('click', function () { clearInterval(timer); show(n); start(); });
    });
    start();
  }

  /* Gallery filters */
  var filterBtns = document.querySelectorAll('.filters:not([data-table-filter]) button');
  filterBtns.forEach(function (b) {
    b.addEventListener('click', function () {
      filterBtns.forEach(function (x) { x.classList.remove('is-active'); });
      b.classList.add('is-active');
      var f = b.dataset.filter;
      document.querySelectorAll('.masonry figure').forEach(function (fig) {
        fig.hidden = !(f === 'all' || (fig.dataset.cat || '').split(' ').indexOf(f) > -1);
      });
    });
  });

  /* Lightbox */
  var lb = document.querySelector('.lightbox');
  if (lb) {
    var lbImg = lb.querySelector('img'), lbCap = lb.querySelector('p');
    var items = [], cur = 0;
    var collect = function () {
      items = Array.prototype.filter.call(document.querySelectorAll('[data-lightbox] figure'), function (f) { return !f.hidden; });
    };
    var open = function (n) {
      cur = (n + items.length) % items.length;
      var img = items[cur].querySelector('img');
      lbImg.src = img.currentSrc || img.src;
      lbImg.alt = img.alt;
      var cap = items[cur].querySelector('figcaption');
      lbCap.textContent = cap ? cap.textContent : img.alt;
      lb.classList.add('open');
      body.style.overflow = 'hidden';
    };
    var close = function () { lb.classList.remove('open'); body.style.overflow = ''; };
    document.querySelectorAll('[data-lightbox] figure').forEach(function (fig) {
      fig.addEventListener('click', function () { collect(); open(items.indexOf(fig)); });
    });
    lb.querySelector('.lb-close').addEventListener('click', close);
    lb.querySelector('.lb-prev').addEventListener('click', function (e) { e.stopPropagation(); open(cur - 1); });
    lb.querySelector('.lb-next').addEventListener('click', function (e) { e.stopPropagation(); open(cur + 1); });
    lb.addEventListener('click', function (e) { if (e.target === lb) close(); });
    document.addEventListener('keydown', function (e) {
      if (!lb.classList.contains('open')) return;
      if (e.key === 'Escape') close();
      if (e.key === 'ArrowLeft') open(cur - 1);
      if (e.key === 'ArrowRight') open(cur + 1);
    });
  }

  var isEn = document.documentElement.lang === 'en';
  var store = {
    get: function (k) { try { return JSON.parse(localStorage.getItem('rsc_' + k)) || []; } catch (e) { return []; } },
    set: function (k, v) { try { localStorage.setItem('rsc_' + k, JSON.stringify(v)); } catch (e) {} }
  };

  /* Forms: until a real backend is connected, enquiries are kept in this browser
     so the Admin portal demo can show them (see portal/ and backend/README.md). */
  document.querySelectorAll('[data-demo-form]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      var key = f.dataset.store;
      if (key) {
        var data = {}; new FormData(f).forEach(function (v, k) { data[k] = v; });
        data.id = Date.now(); data.date = new Date().toISOString().slice(0, 10); data.status = 'new';
        var list = store.get(key); list.unshift(data); store.set(key, list);
      }
      var msg = f.querySelector('.form-response');
      if (msg) msg.textContent = isEn
        ? 'Thank you! We have received your details. The office will contact you. Call 01309130642 for urgent queries.'
        : 'ধন্যবাদ! আপনার তথ্য পাওয়া গেছে। অফিস থেকে যোগাযোগ করা হবে। জরুরি প্রয়োজনে কল করুন: ০১৩০৯১৩০৬৪২';
      f.reset();
    });
  });

  /* Notices published from the Admin portal (demo: same browser) */
  var feed = document.querySelector('[data-notice-feed]');
  if (feed) {
    var ns = store.get('notices').filter(function (x) { return x.published; });
    if (ns.length) {
      feed.innerHTML = '<ul class="notice-list" style="margin-bottom:12px">' + ns.map(function (x) {
        var d = new Date(x.date);
        return '<li><div class="notice-item"><span class="notice-date"><b>' + d.getDate() + '/' + (d.getMonth() + 1) + '</b><span>' + d.getFullYear() + '</span></span><span><h4>' +
          String(x.title).replace(/</g, '&lt;') + '</h4><small>' + String(x.body || '').replace(/</g, '&lt;') + '</small></span></div></li>';
      }).join('') + '</ul>';
    }
  }

  /* Teacher table: search + filter */
  var tsearch = document.querySelector('.table-search');
  var ttable = document.querySelector('[data-searchable]');
  var tfilter = 'all';
  var applyT = function () {
    if (!ttable) return;
    var q = (tsearch && tsearch.value || '').toLowerCase().trim();
    ttable.querySelectorAll('tbody tr').forEach(function (tr) {
      var okF = tfilter === 'all' || tr.dataset.group === tfilter;
      var okQ = !q || tr.textContent.toLowerCase().indexOf(q) > -1;
      tr.hidden = !(okF && okQ);
    });
  };
  if (tsearch) tsearch.addEventListener('input', applyT);
  document.querySelectorAll('[data-table-filter] button').forEach(function (b, _, all) {
    b.addEventListener('click', function () {
      Array.prototype.forEach.call(b.parentElement.children, function (x) { x.classList.remove('is-active'); });
      b.classList.add('is-active'); tfilter = b.dataset.filter; applyT();
    });
  });

  /* Remember language choice */
  document.querySelectorAll('[data-lang-switch]').forEach(function (a) {
    a.addEventListener('click', function () { try { localStorage.setItem('rsc_lang', isEn ? 'bn' : 'en'); } catch (e) {} });
  });

  /* Reveal on scroll */
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
  }

  /* Year */
  document.querySelectorAll('[data-year]').forEach(function (el) {
    var y = new Date().getFullYear().toString(); el.textContent = isEn ? y : y.replace(/\d/g, function (d) { return '০১২৩৪৫৬৭৮৯'[d]; });
  });
});
