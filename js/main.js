// =========================================================
// CipherCore Security — Main Script
// =========================================================

(function () {
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------- Footer year ----------
  const yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  // ---------- "What we do" reveal motion ----------
  const pillarsGrid = document.querySelector('.pillars-grid');
  if (pillarsGrid) {
    const pillars = pillarsGrid.querySelectorAll('.pillar');
    if (!reduceMotion && 'IntersectionObserver' in window) {
      pillarsGrid.classList.add('motion-ready');
      const pillarsObserver = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            pillarsObserver.unobserve(entry.target);
          }
        });
      }, { threshold: 0.25 });
      pillars.forEach((pillar) => pillarsObserver.observe(pillar));
    } else {
      pillars.forEach((pillar) => pillar.classList.add('is-visible'));
    }
  }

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

  // ---------- Free Cyber Health Check ----------
  const healthForm = document.getElementById('cyber-health-form');
  const healthResult = document.getElementById('health-check-result');
  const healthResultLevel = document.getElementById('health-result-level');
  const healthResultScore = document.getElementById('health-result-score');
  const healthResultMessage = document.getElementById('health-result-message');
  const healthResultWhatsapp = document.getElementById('health-result-whatsapp');
  const healthReset = document.getElementById('health-check-reset');

  if (healthForm && healthResult) {
    healthForm.addEventListener('submit', (event) => {
      event.preventDefault();

      const answers = [...healthForm.querySelectorAll('input[type="radio"]:checked')];
      if (answers.length !== 5) {
        healthForm.reportValidity();
        return;
      }

      const score = answers.reduce((total, answer) => total + Number(answer.value), 0);
      let level;
      let message;
      let whatsappMessage;

      if (score <= 1) {
        level = 'Low risk';
        message = "Well done! You're ahead of most SA businesses. Book a free refresher to stay safe.";
        whatsappMessage = 'Hi CipherCore, I scored low risk on the free Cyber Health Check. I would like to book a free refresher.';
      } else if (score <= 3) {
        level = 'Medium risk';
        message = 'You have gaps hackers love. One click could cost you. Book a CipherCore Awareness Session.';
        whatsappMessage = 'Hi CipherCore, I scored medium risk on the free Cyber Health Check. I would like to book a CipherCore Awareness Session.';
      } else {
        level = 'High risk';
        message = 'URGENT: Your business is exposed. Book a Free Risk Assessment with CipherCore this week.';
        whatsappMessage = 'Hi CipherCore, I scored high risk on the free Cyber Health Check. I would like to book a Free Risk Assessment this week.';
      }

      healthResultLevel.textContent = `${level} · ${score} out of 5 points`;
      healthResultLevel.dataset.level = level.toLowerCase().replace(' ', '-');
      healthResultScore.textContent = `${score} ${score === 1 ? 'Point' : 'Points'} — ${level.toUpperCase()}`;
      healthResultMessage.textContent = message;
      healthResultWhatsapp.href = `https://wa.me/27647611244?text=${encodeURIComponent(whatsappMessage)}`;
      healthResult.hidden = false;
      healthResult.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' });
    });

    if (healthReset) {
      healthReset.addEventListener('click', () => {
        healthForm.reset();
        healthResult.hidden = true;
        healthForm.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'start' });
      });
    }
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
