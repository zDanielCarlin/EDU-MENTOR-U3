'use strict';

document.addEventListener('DOMContentLoaded', () => {
  // Menú móvil lateral
  const sidebar = document.getElementById('sidebar');
  document.querySelectorAll('[data-menu-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => sidebar?.classList.toggle('open'));
  });

  // Cierre de alertas
  document.querySelectorAll('[data-dismiss]').forEach((btn) => {
    btn.addEventListener('click', () => btn.closest('.alert')?.remove());
  });

  // Mostrar/ocultar contraseñas
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
      btn.setAttribute('aria-label', input.type === 'password' ? 'Mostrar contraseña' : 'Ocultar contraseña');
    });
  });

  // Confirmación antes de archivar/eliminar
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });

  // Nombre de archivo seleccionado en dropzone
  document.querySelectorAll('input[type="file"]').forEach((input) => {
    input.addEventListener('change', () => {
      const label = input.closest('label');
      const title = label?.querySelector('strong');
      if (title && input.files?.length) {
        title.textContent = input.files[0].name;
      }
    });
  });

  // Estado de carga al enviar formularios de IA / indexación
  document.querySelectorAll('form[data-loading-text]').forEach((form) => {
    form.addEventListener('submit', () => {
      const submit = form.querySelector('button[type="submit"], button:not([type])');
      if (!submit || submit.disabled) return;
      submit.disabled = true;
      submit.classList.add('is-loading');
      submit.textContent = form.dataset.loadingText;
    });
  });

  // Contador de caracteres en vivo
  document.querySelectorAll('[data-char-count]').forEach((badge) => {
    const field = document.getElementById(badge.dataset.charCount);
    if (!field) return;
    const max = field.getAttribute('maxlength') || '1500';
    const update = () => {
      badge.textContent = `${field.value.length} / ${max}`;
    };
    field.addEventListener('input', update);
    update();
  });

  // Citas interactivas [1], [2] -> scroll suave y resaltado de fuente
  document.querySelectorAll('[data-cite]').forEach((chip) => {
    chip.addEventListener('click', (event) => {
      const target = document.getElementById(`fuente-${chip.dataset.cite}`);
      if (!target) return;
      event.preventDefault();
      document.querySelectorAll('.source-highlight').forEach((el) => el.classList.remove('source-highlight'));
      target.classList.add('source-highlight');
      target.scrollIntoView({ behavior: 'smooth', block: 'center' });
      window.setTimeout(() => target.classList.remove('source-highlight'), 2600);
    });
  });

  // Copiar respuesta y fuentes con un clic
  const copyBtn = document.querySelector('[data-copy-answer]');
  if (copyBtn && navigator.clipboard) {
    copyBtn.addEventListener('click', async () => {
      const q = document.getElementById('copy-question')?.textContent?.trim() || '';
      const a = document.getElementById('copy-answer')?.textContent?.trim() || '';
      const sources = Array.from(document.querySelectorAll('.source-item')).map((item) => {
        const num = item.querySelector('.source-number')?.textContent?.trim() || '';
        const title = item.querySelector('strong')?.textContent?.trim() || '';
        return `${num} ${title}`;
      });
      const text = [`Pregunta: ${q}`, '', `Respuesta EduMentor RAG:`, a, '', 'Fuentes:', ...sources].join('\n');
      try {
        await navigator.clipboard.writeText(text);
        const orig = copyBtn.textContent;
        copyBtn.textContent = '✓ Copiado al portapapeles';
        window.setTimeout(() => { copyBtn.textContent = orig; }, 2000);
      } catch (_) {}
    });
  }

  // Selector de pregunta del banco en Laboratorio A/B
  const bancoSelect = document.querySelector('[data-banco-selector]');
  if (bancoSelect) {
    bancoSelect.addEventListener('change', () => {
      const opt = bancoSelect.options[bancoSelect.selectedIndex];
      const enunciado = opt?.dataset?.enunciado;
      const textarea = document.getElementById('pregunta_ab');
      if (enunciado && textarea) {
        textarea.value = enunciado;
      }
    });
  }
});
