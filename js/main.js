// =========================================================
// CipherCore Security — Main Script
// =========================================================

(function () {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const christmasSeason = new Date().getMonth() === 11;
  document.body.classList.toggle('christmas-season', christmasSeason);

  // ---------- Footer year ----------
  const yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  // ---------- Cloudflare Turnstile on Formspree forms ----------
  const contactForms = document.querySelectorAll('form[action^="https://formspree.io/"]');
  if (contactForms.length) {
    contactForms.forEach((form) => {
      if (form.querySelector('.cf-turnstile')) return;

      const widget = document.createElement('div');
      widget.className = 'cf-turnstile';
      widget.dataset.sitekey = '0x4AAAAAAGS7yhda3klDQwqq';
      widget.dataset.action = 'contact';
      widget.dataset.theme = 'auto';

      const errorMessage = document.createElement('p');
      errorMessage.setAttribute('role', 'alert');
      errorMessage.hidden = true;
      errorMessage.textContent = 'Please complete the security check before sending your enquiry.';
      errorMessage.style.color = '#b91c1c';

      const submitButton = form.querySelector('[type="submit"]');
      if (submitButton) {
        form.insertBefore(widget, submitButton);
        form.insertBefore(errorMessage, submitButton);
      } else {
        form.append(widget, errorMessage);
      }

      // Require a Turnstile response for normal browser submissions. The form
      // handler must also verify cf-turnstile-response server-side.
      form.addEventListener('submit', (event) => {
        const response = form.querySelector('[name="cf-turnstile-response"]');
        if (!response || !response.value.trim()) {
          event.preventDefault();
          errorMessage.hidden = false;
        } else {
          errorMessage.hidden = true;
        }
      });
    });

    const turnstileScript = document.createElement('script');
    turnstileScript.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
    turnstileScript.async = true;
    turnstileScript.defer = true;
    document.head.appendChild(turnstileScript);
  }

  // ---------- Mobile nav toggle ----------
  const navToggle = document.querySelector('.nav-toggle');
  const navEl = document.querySelector('.nav');
  if (navToggle && navEl) {
    navToggle.setAttribute('aria-expanded', 'false');
    navToggle.addEventListener('click', () => {
      const isOpen = navEl.classList.toggle('menu-open');
      navToggle.setAttribute('aria-expanded', String(isOpen));
    });
    navEl.querySelectorAll('.nav-links a').forEach(a => {
      a.addEventListener('click', () => {
        navEl.classList.remove('menu-open');
        navToggle.setAttribute('aria-expanded', 'false');
      });
    });
  }

  // ---------- SITE-WIDE BINARY RAIN ----------
  const canvas = document.getElementById('siteCanvas');
  if (canvas && !reduceMotion) {
    const ctx = canvas.getContext('2d');
    let width, height, columns, drops;
    const fontSize = 16;
    const chars = '01'.split('');

    function resize() {
      width = window.innerWidth;
      height = window.innerHeight;
      canvas.width = width * window.devicePixelRatio;
      canvas.height = height * window.devicePixelRatio;
      canvas.style.width = width + 'px';
      canvas.style.height = height + 'px';
      ctx.setTransform(window.devicePixelRatio, 0, 0, window.devicePixelRatio, 0, 0);
      columns = Math.floor(width / fontSize);
      drops = new Array(columns).fill(0).map(() => Math.random() * -height);
    }

    function draw() {
      // Clear with a transparent fade to keep the trail
      ctx.fillStyle = 'rgba(0, 0, 0, 0.1)';
      ctx.fillRect(0, 0, width, height);

      // Draw characters
      ctx.fillStyle = '#1e293b'; // Dark slate color, visible on white
      ctx.font = fontSize + 'px ui-monospace, monospace';

      for (let i = 0; i < drops.length; i++) {
        const char = chars[Math.floor(Math.random() * chars.length)];
        const x = i * fontSize;
        const y = drops[i];
        ctx.fillText(char, x, y);

        if (y > height && Math.random() > 0.975) {
          drops[i] = 0;
        } else {
          drops[i] += fontSize * 0.5;
        }
      }
    }

    let rafId = null;
    function loop() { draw(); rafId = requestAnimationFrame(loop); }
    function start() { if (!rafId) loop(); }
    function stop() { if (rafId) { cancelAnimationFrame(rafId); rafId = null; } }

    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', () => document.hidden ? stop() : start());

    resize();
    start();
  }

  const snowCanvas = document.getElementById('snowCanvas');
  if (snowCanvas && christmasSeason && !reduceMotion) {
    const snowContext = snowCanvas.getContext('2d');
    let snowWidth, snowHeight, flakes, snowRafId = null;

    function resizeSnow() {
      const ratio = Math.min(window.devicePixelRatio || 1, 2);
      snowWidth = window.innerWidth;
      snowHeight = window.innerHeight;
      snowCanvas.width = snowWidth * ratio;
      snowCanvas.height = snowHeight * ratio;
      snowContext.setTransform(ratio, 0, 0, ratio, 0, 0);
      const count = Math.min(110, Math.max(45, Math.round(snowWidth / 14)));
      flakes = Array.from({ length: count }, () => ({
        x: Math.random() * snowWidth,
        y: Math.random() * snowHeight,
        size: Math.random() * 10 + 12,
        speed: Math.random() * 1.1 + 0.5,
        drift: Math.random() * 0.6 - 0.3,
        angle: Math.random() * Math.PI * 2,
        spin: (Math.random() - 0.5) * 0.015,
        opacity: Math.random() * 0.35 + 0.45
      }));
    }

    function drawSnow() {
      snowContext.clearRect(0, 0, snowWidth, snowHeight);
      snowContext.fillStyle = '#fff';
      snowContext.shadowColor = 'rgba(15, 23, 42, 0.35)';
      snowContext.shadowBlur = 3;
      snowContext.textAlign = 'center';
      snowContext.textBaseline = 'middle';
      flakes.forEach((flake) => {
        snowContext.save();
        snowContext.globalAlpha = flake.opacity;
        snowContext.translate(flake.x, flake.y);
        snowContext.rotate(flake.angle);
        snowContext.font = `${flake.size}px Arial, sans-serif`;
        snowContext.fillText('❄', 0, 0);
        snowContext.restore();
        flake.angle += flake.spin;
        flake.y += flake.speed;
        flake.x += flake.drift;
        if (flake.y > snowHeight + flake.size) {
          flake.y = -flake.size;
          flake.x = Math.random() * snowWidth;
        }
        if (flake.x < -flake.size) flake.x = snowWidth + flake.size;
        if (flake.x > snowWidth + flake.size) flake.x = -flake.size;
      });
      snowRafId = requestAnimationFrame(drawSnow);
    }

    function startSnow() {
      if (!snowRafId) snowRafId = requestAnimationFrame(drawSnow);
    }

    function stopSnow() {
      if (snowRafId) {
        cancelAnimationFrame(snowRafId);
        snowRafId = null;
      }
    }

    window.addEventListener('resize', resizeSnow);
    document.addEventListener('visibilitychange', () => document.hidden ? stopSnow() : startSnow());
    resizeSnow();
    startSnow();
  }

  // ---------- Terminal typing ----------
  const terminalBody = document.querySelector('.terminal-body');
  if (terminalBody && !reduceMotion) {
    const lines = [
      { prompt: '$', cmd: 'ciphercore --status', out: '→ PROTECTED · 0 threats active', cls: 'ok' },
      { prompt: '$', cmd: 'ciphercore --mission', out: '→ Building useful, secure technology.', cls: 'hl' },
      { prompt: '$', cmd: 'ciphercore --services', out: '→ Software · Cybersecurity · IT Support', cls: 'ok' }
    ];
    let currentLine = 0;

    function clearTerminal() { terminalBody.innerHTML = ''; }

    function typeLine() {
      if (currentLine >= lines.length) {
        setTimeout(() => { clearTerminal(); currentLine = 0; typeLine(); }, 3200);
        return;
      }
      const line = lines[currentLine];
      const wrapper = document.createElement('span');
      wrapper.className = 'terminal-line';
      wrapper.innerHTML = '<span class="prompt">' + line.prompt + '</span> ';
      terminalBody.appendChild(wrapper);

      const cmdSpan = document.createElement('span');
      wrapper.appendChild(cmdSpan);
      const cursor = document.createElement('span');
      cursor.className = 'terminal-cursor';
      wrapper.appendChild(cursor);

      let i = 0;
      (function typeCmd() {
        if (i < line.cmd.length) {
          cmdSpan.textContent = line.cmd.slice(0, i + 1);
          i++;
          setTimeout(typeCmd, 40);
        } else {
          cursor.remove();
          setTimeout(() => {
            const outLine = document.createElement('span');
            outLine.className = 'terminal-line';
            outLine.innerHTML = '<span class="' + line.cls + '">' + line.out + '</span>';
            terminalBody.appendChild(outLine);
            currentLine++;
            setTimeout(typeLine, 900);
          }, 400);
        }
      })();
    }

    typeLine();
  }

  // ---------- Count-up stats ----------
  const statNums = document.querySelectorAll('.stat-num[data-target]');
  if (statNums.length && !reduceMotion && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const el = entry.target;
          const target = parseFloat(el.dataset.target);
          const suffix = el.dataset.suffix || '';
          const duration = 1600;
          const start = performance.now();

          function tick(now) {
            const p = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - p, 3);
            const value = Math.floor(target * eased);
            el.textContent = value.toLocaleString() + suffix;
            if (p < 1) requestAnimationFrame(tick);
            else el.textContent = target.toLocaleString() + suffix;
          }
          requestAnimationFrame(tick);
          observer.unobserve(el);
        }
      });
    }, { threshold: 0.4 });

    statNums.forEach(el => observer.observe(el));
  }

})();
