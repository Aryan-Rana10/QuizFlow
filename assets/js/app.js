/**
 * QuizFlow - Interactive Client Engine
 */

// Toast helper
function showToast(message, duration = 3000) {
  let toast = document.getElementById('toastNotification');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toastNotification';
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.style.display = 'block';

  clearTimeout(toast._timeout);
  toast._timeout = setTimeout(() => {
    toast.style.display = 'none';
  }, duration);
}

// Quiz Code Copy to Clipboard (safe on HTTP & HTTPS)
function copyQuizCode(code) {
  if (!code) return;

  const fallbackCopy = () => {
    const input = document.createElement('input');
    input.value = code;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    document.body.removeChild(input);
    showToast(`✓ Quiz Code "${code}" copied to clipboard!`);
  };

  if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
    navigator.clipboard.writeText(code).then(() => {
      showToast(`✓ Quiz Code "${code}" copied to clipboard!`);
    }).catch(fallbackCopy);
  } else {
    fallbackCopy();
  }
}

// Client-side quick table filter
function filterTable(inputId, tableId) {
  const input = document.getElementById(inputId);
  const table = document.getElementById(tableId);
  if (!input || !table) return;

  const filter = input.value.toLowerCase();
  const rows = table.getElementsByTagName('tr');

  for (let i = 1; i < rows.length; i++) {
    const text = rows[i].textContent.toLowerCase();
    rows[i].style.display = text.indexOf(filter) > -1 ? '' : 'none';
  }
}

// Examination Engine (Take Quiz)
let examTimerInterval = null;

function initExamTimer(totalSeconds, timerDisplayId, formId) {
  let remaining = Math.max(0, parseInt(totalSeconds, 10) || 0);
  let hasSubmitted = false;
  const display = document.getElementById(timerDisplayId);
  const form = document.getElementById(formId);

  function update() {
    const safeRemaining = Math.max(0, remaining);
    const minutes = Math.floor(safeRemaining / 60);
    const seconds = safeRemaining % 60;

    if (display) {
      display.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
      if (safeRemaining <= 120) {
        display.classList.add('urgent');
      }
    }

    if (safeRemaining <= 0 && !hasSubmitted) {
      hasSubmitted = true;
      clearInterval(examTimerInterval);
      showToast('Time expired! Automatically submitting your assessment...');
      if (form) {
        form.submit();
      }
      return;
    }
    remaining--;
  }

  update();
  if (!hasSubmitted) {
    examTimerInterval = setInterval(update, 1000);
  }
}

// Question Navigation in Take Quiz
function showQuestion(index) {
  const questions = document.querySelectorAll('.question-block');
  const paletteBtns = document.querySelectorAll('.palette-btn');

  questions.forEach((q, idx) => {
    q.style.display = (idx === index) ? 'block' : 'none';
  });

  paletteBtns.forEach((btn, idx) => {
    if (idx === index) {
      btn.classList.add('active');
    } else {
      btn.classList.remove('active');
    }
  });

  const examCard = document.querySelector('.exam-question-card');
  if (examCard && window.innerWidth < 768) {
    examCard.scrollIntoView({ behavior: 'smooth' });
  }
}

// Mark an option as selected and update palette
function handleOptionSelect(qIndex, radioInput) {
  const paletteBtn = document.getElementById(`palette-btn-${qIndex}`);
  if (paletteBtn) {
    paletteBtn.classList.add('answered');
  }

  const parentCard = radioInput.closest('.exam-options-list');
  if (parentCard) {
    parentCard.querySelectorAll('.exam-option-item').forEach(el => el.classList.remove('selected'));
    const item = radioInput.closest('.exam-option-item');
    if (item) {
      item.classList.add('selected');
    }
  }
}
