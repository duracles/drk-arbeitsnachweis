if ('serviceWorker' in navigator) {
  window.addEventListener('load', () => navigator.serviceWorker.register('sw.js').catch(() => {}));
}

document.querySelectorAll('[data-confirm]').forEach((button) => {
  button.addEventListener('click', (event) => {
    if (!confirm(button.dataset.confirm)) event.preventDefault();
  });
});

let deferredInstallPrompt = null;
const installButton = document.getElementById('pwa-install');
window.addEventListener('beforeinstallprompt', (event) => {
  event.preventDefault();
  deferredInstallPrompt = event;
  if (installButton) installButton.hidden = false;
});
if (installButton) {
  installButton.addEventListener('click', async () => {
    if (!deferredInstallPrompt) return;
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    installButton.hidden = true;
  });
}
window.addEventListener('appinstalled', () => { if (installButton) installButton.hidden = true; });

const offlineHint = document.getElementById('offline-hint');
function updateConnectionState() {
  if (offlineHint) offlineHint.hidden = navigator.onLine;
}
window.addEventListener('online', updateConnectionState);
window.addEventListener('offline', updateConnectionState);
updateConnectionState();

document.querySelectorAll('[data-close-editor]').forEach((backdrop) => {
  backdrop.addEventListener('click', () => {
    const close = document.querySelector('.editor-close');
    if (close) window.location.href = close.href;
  });
});
document.addEventListener('keydown', (event) => {
  if (event.key === 'Escape') {
    const close = document.querySelector('.editor-close');
    if (close) window.location.href = close.href;
  }
});

// Version 2.1: einheitliches Benutzer-Dropdown in Desktop- und Mobilansicht.
const userMenu = document.getElementById('user-menu');
const userMenuTrigger = document.getElementById('user-menu-trigger');
const mobileUserTrigger = document.getElementById('mobile-user-trigger');
function setUserMenu(open) {
  if (!userMenu) return;
  userMenu.hidden = !open;
  if (userMenuTrigger) userMenuTrigger.setAttribute('aria-expanded', open ? 'true' : 'false');
}
if (userMenuTrigger) userMenuTrigger.addEventListener('click', (event) => {
  event.stopPropagation();
  setUserMenu(userMenu.hidden);
});
if (mobileUserTrigger) mobileUserTrigger.addEventListener('click', (event) => {
  event.stopPropagation();
  setUserMenu(userMenu.hidden);
});
document.addEventListener('click', (event) => {
  if (userMenu && !userMenu.hidden && !userMenu.contains(event.target) && !userMenuTrigger?.contains(event.target)) setUserMenu(false);
});
document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setUserMenu(false); });


// Version 2.2: Farbschema Hell, Dunkel oder automatisch nach Systemeinstellung.
const themeMedia = window.matchMedia('(prefers-color-scheme: dark)');
const themeButtons = Array.from(document.querySelectorAll('[data-theme-choice]'));
const themeColorMeta = document.getElementById('theme-color-meta');

function getThemePreference() {
  try { return localStorage.getItem('drk-theme') || 'system'; }
  catch (_) { return 'system'; }
}

function resolvedTheme(preference) {
  return preference === 'dark' || (preference === 'system' && themeMedia.matches) ? 'dark' : 'light';
}

function applyTheme(preference, persist = false) {
  const allowed = ['light', 'dark', 'system'];
  if (!allowed.includes(preference)) preference = 'system';
  const resolved = resolvedTheme(preference);
  document.documentElement.dataset.theme = resolved;
  document.documentElement.dataset.themePreference = preference;
  document.documentElement.style.colorScheme = resolved;
  if (themeColorMeta) themeColorMeta.setAttribute('content', resolved === 'dark' ? '#171a1f' : '#e60005');
  themeButtons.forEach((button) => {
    const active = button.dataset.themeChoice === preference;
    button.setAttribute('aria-checked', active ? 'true' : 'false');
    button.classList.toggle('active', active);
  });
  if (persist) {
    try { localStorage.setItem('drk-theme', preference); } catch (_) {}
  }
}

themeButtons.forEach((button) => {
  button.addEventListener('click', () => applyTheme(button.dataset.themeChoice, true));
});

const handleSystemThemeChange = () => {
  if (getThemePreference() === 'system') applyTheme('system');
};
if (themeMedia.addEventListener) themeMedia.addEventListener('change', handleSystemThemeChange);
else if (themeMedia.addListener) themeMedia.addListener(handleSystemThemeChange);
applyTheme(getThemePreference());

// Version 2.4: Kategorien-Tortendiagramm ohne externe Bibliothek.
(() => {
  const canvas = document.getElementById('category-pie');
  const dataNode = document.getElementById('category-chart-data');
  if (!canvas || !dataNode) return;
  let items = [];
  try { items = JSON.parse(dataNode.textContent || '[]'); } catch (_) { return; }
  const total = items.reduce((sum, item) => sum + Number(item.value || 0), 0);
  if (!total) return;
  const context = canvas.getContext('2d');
  const ratio = Math.max(1, window.devicePixelRatio || 1);
  const cssSize = Math.min(canvas.clientWidth || 340, 340);
  canvas.width = Math.round(cssSize * ratio);
  canvas.height = Math.round(cssSize * ratio);
  context.scale(ratio, ratio);
  const center = cssSize / 2;
  const radius = center - 12;
  const innerRadius = radius * 0.58;
  let angle = -Math.PI / 2;
  items.forEach((item) => {
    const slice = (Number(item.value) / total) * Math.PI * 2;
    context.beginPath();
    context.moveTo(center, center);
    context.arc(center, center, radius, angle, angle + slice);
    context.closePath();
    context.fillStyle = item.color || '#698caf';
    context.fill();
    angle += slice;
  });
  context.beginPath();
  context.arc(center, center, innerRadius, 0, Math.PI * 2);
  const dark = document.documentElement.dataset.theme === 'dark';
  context.fillStyle = dark ? '#20242a' : '#ffffff';
  context.fill();
})();


// Version 2.7: Kanbanboard für geplante Tätigkeiten.
(() => {
  const boards = [...document.querySelectorAll('.kanban-board')];
  if (!boards.length) return;
  // Version 2.9.6: Die konkrete Wochenplanung hat visuell Priorität.
  // Pool und Pool-Filter werden deshalb hinter Montag bis Sonntag einsortiert.
  const poolBoard = document.querySelector('.kanban-pool-board');
  const weeklyBoard = document.querySelector('.kanban-board:not(.kanban-pool-board)');
  const poolFilters = document.querySelector('.pool-filters');
  if (poolBoard && weeklyBoard) weeklyBoard.after(...[poolFilters, poolBoard].filter(Boolean));
  const board = boards[0];
  let dragged = null;
  document.querySelectorAll('.kanban-card').forEach((card) => {
    card.addEventListener('dragstart', () => { dragged = card; card.classList.add('is-dragging'); });
    card.addEventListener('dragend', () => { card.classList.remove('is-dragging'); dragged = null; document.querySelectorAll('.kanban-column').forEach(c => c.classList.remove('drag-over')); });
  });
  document.querySelectorAll('.kanban-column').forEach((column) => {
    column.addEventListener('dragover', (event) => { event.preventDefault(); column.classList.add('drag-over'); });
    column.addEventListener('dragleave', () => column.classList.remove('drag-over'));
    column.addEventListener('drop', async (event) => {
      event.preventDefault(); column.classList.remove('drag-over');
      if (!dragged || dragged.closest('.kanban-column') === column) return;
      const previousStack = dragged.closest('.kanban-stack');
      column.querySelector('.kanban-stack').appendChild(dragged);
      const body = new URLSearchParams({csrf: board.dataset.csrf, action: 'move', id: dragged.dataset.taskId, target_type: column.dataset.date ? 'planned' : 'pool', planned_date: column.dataset.date || ''});
      try {
        const response = await fetch(window.location.href, {method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'}, body});
        const result = await response.json();
        if (!response.ok || !result.ok) throw new Error('move failed');
        window.location.reload();
      } catch (error) {
        previousStack.appendChild(dragged);
        alert('Die Tätigkeit konnte nicht verschoben werden.');
      }
    });
  });
})();

// Version 2.7.5: Detaildialog für geplante Tätigkeiten und Übergabe an den Arbeitsnachweis.
// Version 2.9.6: Pool-Felder im vorhandenen Editor ergänzen.
(() => {
  const form = document.querySelector('.kanban-editor form[method="post"]');
  if (!form) return;
  const params = new URLSearchParams(window.location.search);const editId = params.get('edit');
  const editCard = editId ? document.querySelector(`.kanban-card[data-task-id="${CSS.escape(editId)}"]`) : null;
  const isPool = params.get('new_pool') === '1' || editCard?.dataset.activityPool === '1';
  if (!isPool) return;
  if (!form.querySelector('input[name="activity_type"]')) form.insertAdjacentHTML('afterbegin','<input type="hidden" name="activity_type" value="pool">');
  const dateInput = form.querySelector('input[name="planned_date"]');const dateLabel = dateInput?.closest('label');if (dateLabel) dateLabel.hidden = true;if(dateInput)dateInput.required=false;
  const recurring = form.querySelector('.recurring-option');if (recurring) recurring.hidden = true;
  const heading = document.querySelector('.kanban-editor header h2');if(heading) heading.textContent='Tätigkeitspool';
})();

// Version 2.9.8/2.9.11: Serien und einzelne Pooleinträge gezielt kopieren.
(() => {
  const editor = document.querySelector('.kanban-editor');
  if (!editor) return;
  const template = document.getElementById('pool-copy-template') || document.getElementById('series-copy-template');
  if (!template) return;
  const copyCard = template.content.cloneNode(true);
  const deleteForm = editor.querySelector('.series-delete-actions');
  if (deleteForm) deleteForm.before(copyCard); else editor.append(copyCard);
})();

(() => {
  const dialog = document.getElementById('activity-detail-dialog');
  if (!dialog) return;

  const title = dialog.querySelector('[data-activity-dialog-title]');
  const date = dialog.querySelector('[data-activity-dialog-date]');
  const category = dialog.querySelector('[data-activity-dialog-category]');
  const description = dialog.querySelector('[data-activity-dialog-description]');
  const effortBlock = dialog.querySelector('[data-activity-dialog-effort-block]');
  const effortTitle = dialog.querySelector('[data-activity-dialog-effort-title]');
  const effort = dialog.querySelector('[data-activity-dialog-effort]');
  const creator = dialog.querySelector('[data-activity-dialog-creator]');
  const recurring = dialog.querySelector('[data-activity-dialog-recurring]');
  const imported = dialog.querySelector('[data-activity-dialog-imported]');
  const locked = dialog.querySelector('[data-activity-dialog-locked]');
  const lockedMessage = dialog.querySelector('[data-activity-dialog-locked-message]');
  const worklogLink = dialog.querySelector('[data-activity-dialog-worklog]');
  let currentCard = null;

  const openDialog = (card) => {
    currentCard = card;
    title.textContent = card.dataset.activityTitle || 'Tätigkeit';
    date.textContent = `${card.dataset.activityWeekday || ''}, ${card.dataset.activityDate || ''}`.replace(/^,\s*/, '');
    category.textContent = card.dataset.activityCategory || 'Keine Kategorie';
    description.textContent = card.dataset.activityDescription || 'Für diese Tätigkeit wurden keine weiteren Hinweise hinterlegt.';
    if (effortBlock && effortTitle && effort) {
      const estimatedEffort = card.dataset.activityEffort || '';
      effortBlock.hidden = estimatedEffort === '';
      effortTitle.textContent = card.dataset.activityPool === '1' ? 'Geschätzter Zeitaufwand' : (card.dataset.activityRecurring === '1' ? 'Geschätzter Zeitaufwand pro Woche' : 'Geschätzter einmaliger Zeitaufwand');
      effort.textContent = estimatedEffort;
    }
    creator.textContent = card.dataset.activityCreator || 'Unbekannt';
    recurring.hidden = card.dataset.activityRecurring !== '1' || card.dataset.activityPool === '1';
    const isImported = card.dataset.activityImported === '1';
    const isLocked = card.dataset.activityLocked === '1';
    imported.hidden = !isImported || isLocked;
    if (locked) locked.hidden = !isLocked;
    if (lockedMessage) lockedMessage.hidden = !isLocked;
    if (worklogLink) {
      worklogLink.classList.toggle('is-complete', isImported && !isLocked);
      worklogLink.classList.toggle('is-locked', isLocked);
      if (isLocked) {
        worklogLink.innerHTML = '<span aria-hidden="true">🔒</span> Woche abgeschlossen';
      } else {
        worklogLink.innerHTML = isImported ? '<span aria-hidden="true">✓</span>' : '<span aria-hidden="true">→</span> In Arbeitsnachweis übernehmen';
      }
      worklogLink.setAttribute('aria-disabled', (isImported || isLocked) ? 'true' : 'false');
      worklogLink.href = (isImported || isLocked) ? '#' : (card.dataset.worklogUrl || '#');
    }
    dialog.showModal();
  };

  document.querySelectorAll('[data-activity-open]').forEach((card) => {
    card.tabIndex = 0;
    card.setAttribute('role', 'button');
    card.setAttribute('aria-label', `Details zu ${card.dataset.activityTitle || 'Tätigkeit'} anzeigen`);
    card.addEventListener('click', (event) => {
      if (event.target.closest('[data-activity-edit]')) return;
      openDialog(card);
    });
    card.addEventListener('keydown', (event) => {
      if (event.key !== 'Enter' && event.key !== ' ') return;
      event.preventDefault();
      openDialog(card);
    });
  });


  if (worklogLink) {
    worklogLink.addEventListener('click', (event) => {
      if (worklogLink.getAttribute('aria-disabled') === 'true') { event.preventDefault(); return; }
      if (!currentCard || currentCard.dataset.activityPool !== '1') return;
      event.preventDefault(); dialog.close();
      const days = [...document.querySelectorAll('.kanban-board:not(.kanban-pool-board) .kanban-column[data-date]')].map((column) => ({date: column.dataset.date, label: `${column.querySelector('header span')?.textContent || ''} ${column.querySelector('header strong')?.textContent || ''}`}));
      const picker = document.createElement('dialog');picker.className='activity-day-picker';
      picker.innerHTML=`<form method="dialog" class="activity-dialog-shell pool-partial-picker"><header><div><p class="eyebrow">Tätigkeit übernehmen</p><h2>Tag und Zeitanteil auswählen</h2></div><button class="activity-dialog-close" value="cancel" aria-label="Schließen">×</button></header><section><p>Dokumentiere nur die Zeit, die du an diesem Tag tatsächlich an der Pool-Aufgabe gearbeitet hast.</p><label>Wochentag<select name="pool_day">${days.map(day=>`<option value="${day.date}">${day.label}</option>`).join('')}</select></label><fieldset class="time-fieldset"><legend>Geleisteter Zeitanteil</legend><div class="time-inputs"><div><label>Stunden<input type="number" name="pool_hours" min="0" max="24" value="1"></label></div><div><label>Minuten<select name="pool_minutes"><option value="0">0</option><option value="15">15</option><option value="30">30</option><option value="45">45</option></select></label></div></div></fieldset><label class="recurring-option"><input type="checkbox" name="keep_pool" value="1" checked><span><strong>Aufgabe im Pool behalten</strong><small>Der eingetragene Zeitanteil wird dokumentiert; die Aufgabe bleibt für weitere Teilmengen verfügbar.</small></span></label></section><footer><button class="btn secondary" value="cancel">Abbrechen</button><button class="btn red" value="confirm">Weiter zum Arbeitsnachweis</button></footer></form>`;
      document.body.appendChild(picker);picker.showModal();picker.addEventListener('close',()=>{if(picker.returnValue==='confirm'){const date=picker.querySelector('[name="pool_day"]').value;const minutes=(parseInt(picker.querySelector('[name="pool_hours"]').value,10)||0)*60+(parseInt(picker.querySelector('[name="pool_minutes"]').value,10)||0);if(minutes<=0){alert('Bitte gib einen geleisteten Zeitanteil an.');picker.returnValue='';picker.showModal();return;}const keep=picker.querySelector('[name="keep_pool"]').checked?'1':'0';const dt=new Date(`${date}T12:00:00`);const thursday=new Date(dt);thursday.setDate(dt.getDate()+4-(dt.getDay()||7));const year=thursday.getFullYear();const first=new Date(year,0,1);const week=Math.ceil((((thursday-first)/86400000)+1)/7);window.location.href=`?r=week&year=${year}&week=${week}&date=${encodeURIComponent(date)}&planned_activity=${currentCard.dataset.taskId}&prefill_minutes=${minutes}&keep_pool=${keep}`;}else{picker.remove();}});
    });
  }
  dialog.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && worklogLink && worklogLink.getAttribute('aria-disabled') !== 'true' && document.activeElement === dialog) {
      event.preventDefault(); worklogLink.click();
    }
  });
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
})();

// Genehmigte Tätigkeitsanfragen wahlweise in den Wochenplan oder Pool übernehmen.
(() => {
  const target = document.querySelector('[data-request-target-type]');
  if (!target) return;
  const dateField = document.querySelector('[data-request-planned-date]');
  const dateInput = dateField?.querySelector('input[type="date"]');
  const poolOption = document.querySelector('[data-request-pool-option]');
  const syncTarget = () => {
    const isPool = target.value === 'pool';
    if (dateField) dateField.hidden = isPool;
    if (dateInput) dateInput.required = !isPool;
    if (poolOption) poolOption.hidden = !isPool;
  };
  target.addEventListener('change', syncTarget);
  syncTarget();
})();


// Öffentliches Tätigkeitsformular über die PWA/Web-Share-API teilen.
(() => {
  const button = document.querySelector('[data-share-activity-request]');
  if (!button) return;

  const originalLabel = button.textContent;
  const showResult = (label) => {
    button.textContent = label;
    window.setTimeout(() => { button.textContent = originalLabel; }, 2200);
  };

  button.addEventListener('click', async () => {
    const relativeUrl = button.dataset.shareUrl || '?r=request-activity';
    const url = new URL(relativeUrl, window.location.href).href;
    const title = button.dataset.shareTitle || 'Tätigkeit vorschlagen';
    const shareData = {
      title,
      text: 'Über dieses Formular kann eine Tätigkeit für einen Durchgang vorgeschlagen werden.',
      url
    };

    try {
      if (navigator.share) {
        await navigator.share(shareData);
        return;
      }
      if (navigator.clipboard && window.isSecureContext) {
        await navigator.clipboard.writeText(url);
        showResult('Link kopiert ✓');
        return;
      }
      const helper = document.createElement('textarea');
      helper.value = url;
      helper.setAttribute('readonly', '');
      helper.style.position = 'fixed';
      helper.style.opacity = '0';
      document.body.appendChild(helper);
      helper.select();
      document.execCommand('copy');
      helper.remove();
      showResult('Link kopiert ✓');
    } catch (error) {
      if (error && error.name === 'AbortError') return;
      showResult('Teilen nicht möglich');
    }
  });
})();


// Dynamische Beschriftung des geschätzten Zeitaufwands im öffentlichen Formular.
const recurringEffortToggle = document.querySelector('[data-recurring-effort-toggle]');
const estimatedEffortLabel = document.querySelector('[data-estimated-effort-label]');
if (recurringEffortToggle && estimatedEffortLabel) {
  const updateEffortLabel = () => {
    estimatedEffortLabel.textContent = recurringEffortToggle.checked
      ? 'Geschätzter Zeitaufwand (pro Woche) *'
      : 'Geschätzter Zeitaufwand (einmalig) *';
  };
  recurringEffortToggle.addEventListener('change', updateEffortLabel);
  updateEffortLabel();
}

// v2.8.8 – Hilfe-Dialog über das Fragezeichen in der Kopfzeile.
(() => {
  const dialog = document.getElementById('help-dialog');
  const openButton = document.getElementById('help-dialog-open');
  if (!dialog || !openButton) return;

  const closeButtons = dialog.querySelectorAll('.help-dialog-close, .help-dialog-done');
  openButton.addEventListener('click', () => {
    if (typeof dialog.showModal === 'function') dialog.showModal();
    else dialog.setAttribute('open', '');
  });
  closeButtons.forEach((button) => button.addEventListener('click', () => dialog.close()));
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) dialog.close();
  });
})();


// v2.9.4 – Gewählten Filter der Tätigkeitsanfragen merken.
(() => {
  const tabs = document.querySelector('[data-request-status-tabs]');
  if (!tabs) return;
  const storageKey = 'drk-worklog-activity-request-filter';
  const params = new URLSearchParams(window.location.search);
  const currentStatus = params.get('status');
  const allowed = ['pending', 'accepted', 'rejected', 'all'];

  if (!currentStatus) {
    const savedStatus = localStorage.getItem(storageKey);
    if (savedStatus && allowed.includes(savedStatus) && savedStatus !== 'pending') {
      params.set('status', savedStatus);
      window.location.replace(`${window.location.pathname}?${params.toString()}`);
      return;
    }
  }

  tabs.querySelectorAll('[data-request-status]').forEach((link) => {
    link.addEventListener('click', () => {
      const status = link.getAttribute('data-request-status');
      if (status && allowed.includes(status)) localStorage.setItem(storageKey, status);
    });
  });
})();
