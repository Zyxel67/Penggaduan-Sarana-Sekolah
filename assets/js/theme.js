(function () {
  var storageKey = 'school-app-theme';
  var savedTheme = 'light';

  try {
    savedTheme = window.localStorage.getItem(storageKey) || 'light';
  } catch (error) {
    console.warn('Unable to read the saved theme preference.', error);
  }

  if (savedTheme === 'dark') {
    document.documentElement.classList.add('dark');
  }

  document.addEventListener('DOMContentLoaded', function () {
    var button = document.createElement('button');
    var icon = document.createElement('span');
    var label = document.createElement('span');
    var host = document.querySelector('.user-info') || document.querySelector('.workspace-topbar');

    button.type = 'button';
    button.className = 'theme-toggle';
    icon.className = 'theme-toggle-icon';
    icon.setAttribute('aria-hidden', 'true');
    label.className = 'theme-toggle-label';
    button.appendChild(icon);
    button.appendChild(label);

    if (host) {
      host.appendChild(button);
    } else {
      button.classList.add('theme-toggle-fixed');
      document.body.appendChild(button);
    }

    function updateButton(isDark) {
      icon.textContent = isDark ? '\u2600' : '\u263E';
      label.textContent = isDark ? 'Day mode' : 'Night mode';
      button.setAttribute('aria-label', isDark ? 'Switch to day mode' : 'Switch to night mode');
      button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
      button.title = isDark ? 'Switch to day mode' : 'Switch to night mode';
    }

    updateButton(document.documentElement.classList.contains('dark'));

    button.addEventListener('click', function () {
      var isDark = document.documentElement.classList.toggle('dark');
      updateButton(isDark);

      try {
        window.localStorage.setItem(storageKey, isDark ? 'dark' : 'light');
      } catch (error) {
        console.warn('Unable to save the theme preference.', error);
      }
    });
  });
}());
