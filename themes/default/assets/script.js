(function navToggle() {
  const header = document.querySelector('.score-header');
  const trigger = document.querySelector('.nav-trigger');
  const menu = document.getElementById('mobileMenu');
  const backdrop = document.querySelector('.mobile-backdrop');

  if (!header || !trigger) return;

  function open() {
    header.classList.add('is-open');
    trigger.setAttribute('aria-expanded', 'true');
    menu?.setAttribute('aria-hidden', 'false');
    backdrop?.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
  }

  function close() {
    header.classList.remove('is-open');
    trigger.setAttribute('aria-expanded', 'false');
    menu?.setAttribute('aria-hidden', 'true');
    backdrop?.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';
  }

  trigger.addEventListener('click', () => {
    header.classList.contains('is-open') ? close() : open();
  });

  backdrop?.addEventListener('click', close);

  menu?.querySelectorAll('a').forEach((a) => a.addEventListener('click', close));

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') close();
  });

  window.addEventListener('resize', () => {
    if (window.innerWidth >= 768) close();
  });
})();