document.addEventListener('DOMContentLoaded', () => {
  // Mobile nav toggle
  const toggle = document.getElementById('navToggle');
  const navLinks = document.getElementById('navLinks');
  if (toggle && navLinks) {
    toggle.addEventListener('click', () => navLinks.classList.toggle('open'));
    navLinks.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => navLinks.classList.remove('open'));
    });
  }

  // Project details modal
  const backdrop = document.getElementById('projectModal');
  const closeBtn = document.getElementById('modalClose');
  const mTitle = document.getElementById('modalTitle');
  const mRole = document.getElementById('modalRole');
  const mDesc = document.getElementById('modalDesc');
  const mHighlights = document.getElementById('modalHighlights');

  document.querySelectorAll('[data-project-json]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const data = JSON.parse(btn.getAttribute('data-project-json'));
      mTitle.textContent = data.title;
      mRole.textContent = `${data.role} · ${data.period_label || ''}`;
      mDesc.textContent = data.description || data.summary;
      mHighlights.innerHTML = '';

      (data.highlights || []).forEach((h) => {
        const li = document.createElement('li');
        const label = document.createElement('strong');
        label.textContent = `${h.label}:`;
        li.append(label, ` ${h.details}`);
        mHighlights.appendChild(li);
      });

      backdrop.classList.add('open');
    });
  });

  if (closeBtn && backdrop) {
    closeBtn.addEventListener('click', () => backdrop.classList.remove('open'));
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('open');
    });
  }
});
