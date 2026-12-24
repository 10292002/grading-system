(() => {
  const root = document.documentElement;
  const storageKey = 'gradeflow-theme';
  const validThemes = ['light', 'dark'];

  const iconMarkup = (name) => `<svg class="icon" aria-hidden="true" focusable="false"><use href="assets/icons.svg#${name}"></use></svg>`;

  const savedTheme = localStorage.getItem(storageKey);
  const initialTheme = validThemes.includes(savedTheme) ? savedTheme : 'light';
  root.dataset.theme = initialTheme;

  const updateThemeButtons = () => {
    document.querySelectorAll('.theme-toggle').forEach((button) => {
      const nextTheme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      button.innerHTML = iconMarkup(nextTheme === 'dark' ? 'moon' : 'sun');
      button.setAttribute('aria-label', `Switch to ${nextTheme} theme`);
      button.title = `Switch to ${nextTheme} theme`;
    });
  };

  updateThemeButtons();
  document.querySelectorAll('.theme-toggle').forEach((button) => {
    button.addEventListener('click', () => {
      root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
      localStorage.setItem(storageKey, root.dataset.theme);
      updateThemeButtons();
    });
  });

  document.querySelectorAll('[data-action="print"]').forEach((button) => {
    button.addEventListener('click', () => window.print());
  });

  const sidebar = document.querySelector('#app-sidebar');
  const sidebarToggle = document.querySelector('.sidebar-toggle');
  const sidebarClose = document.querySelector('.sidebar-close');
  const mobileViewport = window.matchMedia('(max-width: 699px)');
  let backdrop;
  const setMobileSidebar = (open) => {
    if (!sidebar || !sidebarToggle) return;
    sidebar.classList.toggle('mobile-open', open);
    document.body.classList.toggle('navigation-open', open);
    sidebarToggle.setAttribute('aria-expanded', String(open));
    sidebarToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    sidebarToggle.innerHTML = iconMarkup(open ? 'close' : 'menu');
    if (open && !backdrop) {
      backdrop = document.createElement('button');
      backdrop.className = 'sidebar-backdrop';
      backdrop.type = 'button';
      backdrop.setAttribute('aria-label', 'Close navigation');
      backdrop.addEventListener('click', () => setMobileSidebar(false));
      document.body.append(backdrop);
    }
    if (backdrop) backdrop.hidden = !open;
  };

  sidebarToggle?.addEventListener('click', () => {
    if (mobileViewport.matches) setMobileSidebar(!sidebar?.classList.contains('mobile-open'));
    else {
      const collapsed = document.body.classList.toggle('sidebar-collapsed');
      sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
      sidebarToggle.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    }
  });
  sidebarClose?.addEventListener('click', () => setMobileSidebar(false));
  sidebar?.querySelectorAll('.nav-item').forEach((link) => {
    link.addEventListener('click', () => {
      if (mobileViewport.matches) setMobileSidebar(false);
    });
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && mobileViewport.matches) setMobileSidebar(false);
  });
  mobileViewport.addEventListener('change', () => setMobileSidebar(false));

  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  document.querySelectorAll('form[data-loading-form]').forEach((form) => {
    form.addEventListener('submit', () => {
      const button = form.querySelector('.sign-in-button');
      if (!button) return;
      button.disabled = true;
      button.classList.add('is-loading');
      button.setAttribute('aria-busy', 'true');
    });
  });

  const welcomeLoader = document.querySelector('.welcome-loader');
  if (welcomeLoader) window.setTimeout(() => welcomeLoader.classList.add('is-done'), 1450);
})();
