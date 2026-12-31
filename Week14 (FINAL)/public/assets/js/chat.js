(function () {
  function getApiBase() {
    const loc = window.location;
    const lower = decodeURIComponent(loc.pathname).toLowerCase();
    if (lower.indexOf('/week14 (final)/') !== -1) {
      return `${loc.protocol}//${loc.hostname}:${loc.port || '8000'}/Week14%20(FINAL)/api`;
    }
    if (lower.indexOf('/week14/') !== -1) {
      return `${loc.protocol}//${loc.hostname}:${loc.port || '8000'}/Week14/api`;
    }
    if (loc.port && loc.port !== '8000') {
      return `${loc.protocol}//${loc.hostname}:8000/api`;
    }
    return '/api';
  }

  function escapeHtml(text) {
    return String(text == null ? '' : text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function getSessionId() {
    try {
      let sid = localStorage.getItem('cepatik_chat_session_id');
      if (!sid) {
        sid = 'chat_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 8);
        localStorage.setItem('cepatik_chat_session_id', sid);
      }
      return sid;
    } catch (e) {
      return 'chat_guest_' + Date.now().toString(36);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    const fab = document.getElementById('cepatikChatFab');
    const drawer = document.getElementById('cepatikChatDrawer');
    const closeBtn = document.getElementById('cepatikChatClose');
    const form = document.getElementById('chatSendForm');
    const input = document.getElementById('chatMessageInput');
    const nameInput = document.getElementById('chatSenderName');
    const ticketInput = document.getElementById('chatTicketRef');
    const list = document.getElementById('chatMessagesList');

    if (!fab || !drawer || !list) return;

    const sessionId = getSessionId();
    let pollTimer = null;
    let isOpen = false;

    try {
      if (nameInput) nameInput.value = localStorage.getItem('cepatik_chat_name') || '';
      if (ticketInput) ticketInput.value = localStorage.getItem('cepatik_chat_ticket') || '';
    } catch (e) {}

    if (nameInput) {
      nameInput.addEventListener('input', function () {
        try { localStorage.setItem('cepatik_chat_name', this.value.trim()); } catch (e) {}
      });
    }
    if (ticketInput) {
      ticketInput.addEventListener('input', function () {
        try { localStorage.setItem('cepatik_chat_ticket', this.value.trim().toUpperCase()); } catch (e) {}
      });
    }

    function renderMessages(items) {
      if (!Array.isArray(items) || items.length === 0) {
        list.innerHTML = `
          <div class="chat-bubble is-admin">
            <div class="chat-bubble-meta">Operator Cepatik</div>
            <div class="chat-bubble-text">Halo, ada kendala cetak, pembayaran, atau pengantaran area kampus? Tulis pesanmu di bawah ini ya.</div>
          </div>
        `;
        return;
      }

      list.innerHTML = items.map(function (m) {
        const isUser = m.sender_role === 'user';
        return `
          <div class="chat-bubble ${isUser ? 'is-user' : 'is-admin'}">
            <div class="chat-bubble-meta">${escapeHtml(isUser ? (m.sender_name || 'Kamu') : (m.sender_name || 'Operator'))} · ${escapeHtml(m.time || '')}</div>
            <div class="chat-bubble-text">${escapeHtml(m.message)}</div>
          </div>
        `;
      }).join('');

      list.scrollTop = list.scrollHeight;
    }

    async function fetchMessages() {
      try {
        const res = await fetch(`${getApiBase()}/chat/messages?session_id=${encodeURIComponent(sessionId)}`, {
          headers: { 'Accept': 'application/json' }
        });
        if (!res.ok) return;
        const json = await res.json();
        renderMessages(json.data || []);
      } catch (e) {}
    }

    function openDrawer(prefillTicket) {
      isOpen = true;
      drawer.style.display = 'flex';
      fab.style.display = 'none';
      if (prefillTicket && ticketInput) {
        ticketInput.value = String(prefillTicket).toUpperCase();
        try { localStorage.setItem('cepatik_chat_ticket', ticketInput.value); } catch (e) {}
      }
      fetchMessages();
      if (pollTimer) clearInterval(pollTimer);
      pollTimer = setInterval(fetchMessages, 4000);
      if (input) input.focus();
    }

    function closeDrawer() {
      isOpen = false;
      drawer.style.display = 'none';
      fab.style.display = 'inline-flex';
      if (pollTimer) {
        clearInterval(pollTimer);
        pollTimer = null;
      }
    }

    window.openCepatikChat = openDrawer;

    fab.addEventListener('click', function () {
      openDrawer('');
    });

    if (closeBtn) {
      closeBtn.addEventListener('click', closeDrawer);
    }

    document.querySelectorAll('[data-open-chat="1"]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        openDrawer(btn.getAttribute('data-ticket') || '');
      });
    });

    async function sendUserChatMessage(messageText) {
      const message = String(messageText || '').trim();
      if (!message) return;

      const submitBtn = form ? form.querySelector('button[type="submit"]') : null;
      if (submitBtn) submitBtn.disabled = true;

      try {
        const res = await fetch(`${getApiBase()}/chat/messages`, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json'
          },
          body: JSON.stringify({
            session_id: sessionId,
            sender_name: nameInput ? nameInput.value.trim() : '',
            ticket_code: ticketInput ? ticketInput.value.trim().toUpperCase() : '',
            message: message
          })
        });

        if (res.ok) {
          if (input) input.value = '';
          await fetchMessages();
        }
      } catch (err) {}

      if (submitBtn) submitBtn.disabled = false;
      if (input && isOpen) input.focus();
    }

    document.querySelectorAll('#userChatQuickReplies .chat-quick-chip').forEach(function (chip) {
      chip.addEventListener('click', function () {
        const preset = this.getAttribute('data-quick-msg');
        if (preset) sendUserChatMessage(preset);
      });
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendUserChatMessage(input ? input.value : '');
      });
    }
  });
})();
