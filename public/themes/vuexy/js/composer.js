(function () {
  'use strict';

  var forms = document.getElementById('message-forms');
  if (!forms) return;

  var lastField = null;
  var typeSelect = document.getElementById('type');
  var previewHost = document.getElementById('wa-preview-body');
  var scheduled = null;

  var samples = { name: 'Ahmed', number: '201111347197', random_text: 'kdmw', random_num: '9392' };

  function currentType() {
    if (typeSelect) return typeSelect.value;
    var pane = forms.querySelector(':scope > .tab-pane.active');
    return pane ? pane.id.replace(/message$/, '') : '';
  }

  function activePane() {
    var type = currentType();
    return type ? document.getElementById(type + 'message') : null;
  }

  function targetField() {
    var pane = activePane();
    if (!pane) return null;
    if (lastField && pane.contains(lastField)) return lastField;
    return pane.querySelector('textarea');
  }

  function insertAtCursor(field, text) {
    var start = field.selectionStart == null ? field.value.length : field.selectionStart;
    var end = field.selectionEnd == null ? start : field.selectionEnd;
    field.value = field.value.slice(0, start) + text + field.value.slice(end);
    field.setSelectionRange(start + text.length, start + text.length);
    field.focus();
    field.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function wrapSelection(field, marker) {
    var start = field.selectionStart || 0;
    var end = field.selectionEnd || 0;
    var selected = field.value.slice(start, end);
    var replacement = marker + (selected || '') + marker;
    field.value = field.value.slice(0, start) + replacement + field.value.slice(end);
    var caret = selected ? start + replacement.length : start + marker.length;
    field.setSelectionRange(caret, caret);
    field.focus();
    field.dispatchEvent(new Event('input', { bubbles: true }));
  }

  function prefixLines(field, prefixFor) {
    var start = field.selectionStart || 0;
    var end = field.selectionEnd || 0;
    var from = field.value.lastIndexOf('\n', start - 1) + 1;
    var block = field.value.slice(from, end);
    var lines = block.split('\n').map(function (line, index) { return prefixFor(index) + line; });
    field.value = field.value.slice(0, from) + lines.join('\n') + field.value.slice(end);
    field.focus();
    field.dispatchEvent(new Event('input', { bubbles: true }));
  }

  forms.addEventListener('focusin', function (event) {
    if (event.target.matches('textarea, input[type="text"], input:not([type])')) lastField = event.target;
  });

  document.addEventListener('click', function (event) {
    var token = event.target.closest('[data-mpwa-token]');
    var spin = event.target.closest('[data-mpwa-spin]');
    var wrap = event.target.closest('[data-mpwa-wrap]');
    var list = event.target.closest('[data-mpwa-prefix]');
    if (!token && !spin && !wrap && !list) return;
    event.preventDefault();
    var field = targetField();
    if (!field) return;
    if (token) insertAtCursor(field, token.dataset.mpwaToken);
    else if (spin) {
      var selected = field.value.slice(field.selectionStart || 0, field.selectionEnd || 0).trim();
      insertAtCursor(field, '{' + (selected || spin.dataset.a || 'Hi') + '|' + (spin.dataset.b || 'Hello') + '}');
    } else if (wrap) wrapSelection(field, wrap.dataset.mpwaWrap);
    else if (list) {
      var kind = list.dataset.mpwaPrefix;
      prefixLines(field, function (index) { return kind === 'number' ? (index + 1) + '. ' : kind === 'quote' ? '> ' : '- '; });
    }
  });

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function (char) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]; });
  }

  function whatsappHtml(raw) {
    var text = escapeHtml(raw || '');
    text = text.replace(/\{([^{}|]+)\|([^{}]+)\}/g, function (all, first) { return first; });
    text = text.replace(/\{(name|number|random_text|random_num)\}/g, function (all, key) { return samples[key]; });
    text = text.replace(/```([\s\S]+?)```/g, '<code>$1</code>');
    text = text.replace(/(^|[\s(])\*([^*\n]+)\*(?=$|[\s).,!?])/g, '$1<strong>$2</strong>');
    text = text.replace(/(^|[\s(])_([^_\n]+)_(?=$|[\s).,!?])/g, '$1<em>$2</em>');
    text = text.replace(/(^|[\s(])~([^~\n]+)~(?=$|[\s).,!?])/g, '$1<s>$2</s>');
    return text.split('\n').map(function (line) {
      if (/^&gt; /.test(line)) return '<q>' + line.slice(5) + '</q>';
      if (/^- /.test(line)) return '• ' + line.slice(2);
      return line;
    }).join('\n');
  }

  function value(pane, name) {
    var element = pane.querySelector('[name="' + name + '"]');
    return element ? element.value : '';
  }

  function node(tag, className, html) {
    var element = document.createElement(tag);
    if (className) element.className = className;
    if (html !== undefined) element.innerHTML = html;
    return element;
  }

  function mediaBlock(url, kind) {
    var box = node('div', 'wa-media');
    var icons = { image: 'photo', video: 'player-play', audio: 'microphone', document: 'file-text', sticker: 'sticker' };
    if (url && /^https?:\/\//i.test(url) && (kind === 'image' || kind === 'sticker')) {
      var image = document.createElement('img');
      image.alt = '';
      image.src = url;
      image.addEventListener('error', function () { box.textContent = ''; box.appendChild(node('i', 'icon-base ti tabler-' + icons[kind] + ' icon-xl')); });
      box.appendChild(image);
    } else {
      box.appendChild(node('i', 'icon-base ti tabler-' + (icons[kind] || 'photo') + ' icon-xl'));
    }
    return box;
  }

  function render() {
    scheduled = null;
    if (!previewHost) return;
    var pane = activePane();
    previewHost.textContent = '';
    var type = currentType();
    if (!pane || !type) {
      previewHost.appendChild(node('div', 'wa-empty', previewHost.dataset.empty || ''));
      return;
    }

    var bubble = node('div', 'wa-bubble');
    var message = value(pane, 'message') || value(pane, 'caption');
    var footer = value(pane, 'footer');
    var actions = null;

    if (type === 'text' || type === 'channel') {
      bubble.appendChild(node('p', 'wa-text', whatsappHtml(message)));
    } else if (type === 'poll') {
      bubble.appendChild(node('p', 'wa-text', '<strong>' + escapeHtml(value(pane, 'name') || '—') + '</strong>'));
      pane.querySelectorAll('input[name^="option["]').forEach(function (option) {
        bubble.appendChild(node('div', 'wa-card mt-1', '<i class="icon-base ti tabler-circle"></i><div>' + escapeHtml(option.value || '...') + '</div>'));
      });
    } else if (type === 'media') {
      var kind = (pane.querySelector('[name="media_type"]:checked') || {}).value || 'document';
      bubble.appendChild(mediaBlock(value(pane, 'url'), kind));
      if (value(pane, 'caption').trim()) bubble.appendChild(node('p', 'wa-text', whatsappHtml(value(pane, 'caption'))));
    } else if (type === 'sticker') {
      bubble = node('div', 'wa-bubble');
      bubble.appendChild(mediaBlock(value(pane, 'url'), 'sticker'));
    } else if (type === 'location') {
      bubble.appendChild(node('div', 'wa-card', '<i class="icon-base ti tabler-map-pin icon-lg"></i><div>' + escapeHtml(value(pane, 'latitude') || '0') + ', ' + escapeHtml(value(pane, 'longitude') || '0') + '</div>'));
    } else if (type === 'vcard') {
      bubble.appendChild(node('div', 'wa-card', '<i class="icon-base ti tabler-user icon-lg"></i><div><strong>' + escapeHtml(value(pane, 'name') || '—') + '</strong><small class="d-block opacity-75">+' + escapeHtml(value(pane, 'phone')) + '</small></div>'));
    } else if (type === 'product') {
      bubble.appendChild(mediaBlock(value(pane, 'image'), 'image'));
      bubble.appendChild(node('p', 'wa-text', '<strong>' + escapeHtml(value(pane, 'product_title') || '—') + '</strong>\n' + escapeHtml(value(pane, 'company_name')) + '\n' + escapeHtml(value(pane, 'price') ? value(pane, 'price') + ' ' + value(pane, 'currency') : '')));
    } else if (type === 'button' || type === 'list') {
      var image = value(pane, 'image');
      if (image) bubble.appendChild(mediaBlock(image, 'image'));
      if (type === 'list' && value(pane, 'name')) bubble.appendChild(node('p', 'wa-text', '<strong>' + escapeHtml(value(pane, 'name')) + '</strong>'));
      bubble.appendChild(node('p', 'wa-text', whatsappHtml(message)));
      actions = node('div', 'wa-actions');
      if (type === 'button') {
        var glyphs = { reply: 'corner-up-left', url: 'external-link', call: 'phone', copy: 'copy' };
        pane.querySelectorAll('.button-block').forEach(function (block) {
          var kindSelect = block.querySelector('.button-type');
          var label = block.querySelector('input[name$="[displayText]"]');
          actions.appendChild(node('div', 'wa-action', '<i class="icon-base ti tabler-' + (glyphs[kindSelect ? kindSelect.value : 'reply'] || 'click') + '"></i>' + escapeHtml(label && label.value ? label.value : '...')));
        });
      } else {
        actions.appendChild(node('div', 'wa-action', '<i class="icon-base ti tabler-list"></i>' + escapeHtml(value(pane, 'buttontext') || '...')));
      }
    }

    if (footer.trim()) bubble.appendChild(node('span', 'wa-footer', escapeHtml(footer)));
    var now = new Date();
    bubble.appendChild(node('span', 'wa-time', now.getHours() + ':' + String(now.getMinutes()).padStart(2, '0')));
    if (actions && actions.children.length) bubble.appendChild(actions);

    previewHost.appendChild(bubble);

    if (type === 'list') {
      var rows = node('div', 'wa-rows wa-bubble mt-2');
      var any = false;
      pane.querySelectorAll('.section').forEach(function (section) {
        var title = section.querySelector('input[name$="[title]"]');
        if (title && title.value) { rows.appendChild(node('strong', '', escapeHtml(title.value))); any = true; }
        section.querySelectorAll('.row-input').forEach(function (row) {
          var inputs = row.querySelectorAll('input');
          if (inputs[0] && inputs[0].value) { rows.appendChild(node('div', '', escapeHtml(inputs[0].value) + (inputs[1] && inputs[1].value ? '<small>' + escapeHtml(inputs[1].value) + '</small>' : ''))); any = true; }
        });
      });
      if (any) previewHost.appendChild(rows);
    }
  }

  function schedule() {
    if (scheduled) return;
    scheduled = setTimeout(render, 80);
  }

  forms.addEventListener('input', schedule);
  forms.addEventListener('change', schedule);
  if (typeSelect) typeSelect.addEventListener('change', schedule);
  document.addEventListener('shown.bs.tab', schedule);
  new MutationObserver(schedule).observe(forms, { childList: true, subtree: true });

  window.updateLivePreview = render;

  var counters = document.querySelectorAll('[data-mpwa-counter]');
  forms.addEventListener('input', function (event) {
    if (!event.target.matches('textarea')) return;
    var holder = event.target.closest('.mpwa-field, .mpwa-editor');
    var counter = holder && holder.querySelector('[data-mpwa-counter]');
    if (counter) counter.textContent = event.target.value.length;
  });

  render();
})();
