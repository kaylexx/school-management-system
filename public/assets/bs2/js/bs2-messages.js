/*
 * V2-15 Messages (T-08) and Communications (P-05). Without script every form still works: the server counts,
 * checks and decides. This adds a live length count under each message field, the family a message goes to in
 * Write to a family, a first draft for the chosen reason, and focus on the conversation title on a phone.
 */
(function () {
  'use strict';
  var TEXT = 160;
  var SUFFIX = / ?\d+ characters fit in one text\.$/;

  function countText(n) {
    if (n <= TEXT) { return n + ' of ' + TEXT + ' characters.'; }
    return n + ' characters: ' + Math.ceil(n / TEXT) + ' text messages.';
  }

  function counter(area, baseFn) {
    var hint = document.getElementById(area.id + '-hint');
    if (!hint) { return function () {}; }
    var update = function () {
      var base = baseFn ? baseFn() : hint.getAttribute('data-base');
      var n = area.value.trim().length;
      hint.textContent = (base ? base + ' ' : '') + (n === 0 ? TEXT + ' characters fit in one text.' : countText(n));
    };
    hint.setAttribute('data-base', hint.textContent.replace(SUFFIX, ''));
    area.addEventListener('input', update);
    update();
    return update;
  }

  document.querySelectorAll('[data-bs2-count] textarea, .ui-thread__reply textarea').forEach(function (area) { counter(area); });

  var form = document.querySelector('[data-bs2-write]');
  if (form) {
    var data = {};
    try { data = JSON.parse(document.getElementById('write-reach').textContent || '{}'); } catch (e) { data = {}; }
    var student = form.querySelector('#write-student');
    var topic = form.querySelector('#write-topic');
    var body = form.querySelector('#write-body');
    var drafts = {
      question: 'I have a question about {first}: ',
      absence: 'Please tell us the reason for {first}\u2019s absence.',
      attendance: 'About {first}\u2019s attendance: ',
      grades: 'I would like to talk about {first}’s grades. ',
      correction: 'About a corrected mark for {first}: ',
      general: ''
    };
    var lastDraft = '';
    var join = function (list) { return list.join(' and '); };
    var base = function () {
      var r = data[student.value];
      if (!r) { return 'Choose a student to see who it goes to.'; }
      var parts = [];
      if (r.text.length) { parts.push('Goes to ' + join(r.text) + ' as a text message.'); }
      if (r.portal.length) { parts.push(r.text.length ? join(r.portal) + ' reads it in the portal.' : 'Goes to ' + join(r.portal) + ' in the portal. No text message is sent.'); }
      return parts.join(' ');
    };
    var update = counter(body, base);
    var draft = function () {
      var r = data[student.value];
      var d = drafts[topic.value];
      if (!r || d === undefined || (body.value !== '' && body.value !== lastDraft)) { return; }
      lastDraft = d.replace('{first}', r.first);
      body.value = lastDraft;
      update();
    };
    student.addEventListener('change', function () { draft(); update(); });
    topic.addEventListener('change', draft);
  }

  // P-05 Send a message: only the fields of the chosen group, a first draft from "Start from", a live count.
  var compose = document.querySelector('[data-bs2-compose]');
  if (compose) {
    var to = compose.querySelector('#to');
    var area = compose.querySelector('#body');
    var tpl = compose.querySelector('#template');
    var templates = {};
    try { templates = JSON.parse(document.getElementById('compose-templates').textContent || '{}'); } catch (e) { templates = {}; }
    var hint = document.getElementById('body-hint');
    var lastTemplate = '';
    var refresh = function () {
      var parts = to.value.split('-');
      compose.querySelectorAll('[data-scope]').forEach(function (block) {
        var want = block.getAttribute('data-scope');
        block.hidden = !(want === parts[1] || want === parts[0]);
      });
      var n = area.value.trim().length;
      if (hint) {
        hint.textContent = parts[0] === 'families'
          ? (n === 0 ? TEXT + ' characters fit in one text.' : countText(n)) + ' Families who chose text messages get a text; the others read it in the portal.'
          : (n === 0 ? '' : n + ' characters. ') + 'Shown in the portal, not sent as a text message.';
      }
    };
    to.addEventListener('change', refresh);
    area.addEventListener('input', refresh);
    tpl.addEventListener('change', function () {
      if (area.value !== '' && area.value !== lastTemplate) { return; }
      lastTemplate = templates[tpl.value] || '';
      area.value = lastTemplate;
      refresh();
    });
    refresh();
  }

  var title = document.getElementById('conversation-title');
  if (title && document.querySelector('.ui-messages--open') && window.matchMedia('(max-width: 767.98px)').matches) {
    title.focus();
  }
}());
