(function () {
  const canvas = document.getElementById('snowCanvas');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const context = canvas && !reduceMotion ? canvas.getContext('2d') : null;
  let active = null;
  let animationFrame = null;
  let width = 0;
  let height = 0;
  let flakes = [];

  function isHolidaySeason() {
    const parts = new Intl.DateTimeFormat('en-US', {
      timeZone: 'Africa/Johannesburg',
      month: 'numeric'
    }).formatToParts(new Date());
    return parts.some((part) => part.type === 'month' && part.value === '12');
  }

  function makeFlake(randomY) {
    const depth = Math.random();
    return {
      x: Math.random() * width,
      y: randomY ? Math.random() * height : -12,
      radius: 0.8 + depth * 2.2,
      speed: 0.35 + depth * 1.15,
      drift: 0.25 + Math.random() * 0.8,
      phase: Math.random() * Math.PI * 2
    };
  }

  function resize() {
    if (!canvas || !context) return;
    const dpr = Math.min(window.devicePixelRatio || 1, 2);
    width = window.innerWidth;
    height = window.innerHeight;
    canvas.width = Math.round(width * dpr);
    canvas.height = Math.round(height * dpr);
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;
    context.setTransform(dpr, 0, 0, dpr, 0, 0);

    const count = Math.min(90, Math.max(35, Math.round(width / 18)));
    while (flakes.length < count) flakes.push(makeFlake(true));
    flakes.length = count;
  }

  function draw() {
    if (!canvas || !context) return;
    context.clearRect(0, 0, width, height);
    flakes.forEach((flake) => {
      flake.y += flake.speed;
      flake.phase += 0.012;
      flake.x += Math.sin(flake.phase) * flake.drift;
      if (flake.y > height + 10 || flake.x < -15 || flake.x > width + 15) {
        Object.assign(flake, makeFlake(false));
        flake.y = -10;
      }
      context.globalAlpha = 0.45 + (flake.radius / 3) * 0.45;
      context.beginPath();
      context.arc(flake.x, flake.y, flake.radius, 0, Math.PI * 2);
      context.fillStyle = '#fff';
      context.fill();
    });
    context.globalAlpha = 1;
    animationFrame = window.requestAnimationFrame(draw);
  }

  function syncSeason() {
    const isActive = isHolidaySeason();
    if (isActive === active) return;
    active = isActive;

    if (isActive) {
      document.body.classList.add('holiday-season');
      if (canvas && context) {
        resize();
        animationFrame = window.requestAnimationFrame(draw);
        window.addEventListener('resize', resize);
      } else if (canvas) {
        canvas.remove();
      }
      return;
    }

    document.body.classList.remove('holiday-season');
    if (animationFrame !== null) window.cancelAnimationFrame(animationFrame);
    animationFrame = null;
    if (canvas && context) context.clearRect(0, 0, width, height);
    window.removeEventListener('resize', resize);
  }

  syncSeason();
  window.setInterval(syncSeason, 60_000);
})();
