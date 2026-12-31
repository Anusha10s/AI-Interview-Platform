/**
 * Live Interview Interface Logic
 * AI INTERVIEW — Single Source of Truth
 */

document.addEventListener('DOMContentLoaded', function () {
    const answerTextarea = document.getElementById('answer_text');
    const charCountEl = document.getElementById('char-count');
    const wordCountEl = document.getElementById('word-count');
    const timerEl = document.getElementById('interview-timer-display');
    const timeHiddenInput = document.getElementById('time_taken_seconds');
    const interviewForm = document.getElementById('interview-form');
    const submitBtn = document.getElementById('submit-answer-btn');

    // 1. Live Character and Word Counter
    if (answerTextarea && charCountEl) {
        answerTextarea.addEventListener('input', function () {
            const text = answerTextarea.value.trim();
            charCountEl.textContent = text.length;
            if (wordCountEl) {
                const words = text ? text.split(/\s+/).length : 0;
                wordCountEl.textContent = words;
            }
        });
    }

    // 2. Elapsed Timer (Stopwatch)
    let elapsedSeconds = 0;
    if (timerEl && timeHiddenInput) {
        setInterval(function () {
            elapsedSeconds++;
            timeHiddenInput.value = elapsedSeconds;

            const mins = String(Math.floor(elapsedSeconds / 60)).padStart(2, '0');
            const secs = String(elapsedSeconds % 60).padStart(2, '0');
            timerEl.textContent = `${mins}:${secs}`;
        }, 1000);
    }

    // 3. Ctrl + Enter Keyboard Shortcut to Submit Answer
    if (answerTextarea && interviewForm) {
        answerTextarea.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                e.preventDefault();
                if (answerTextarea.value.trim().length > 0) {
                    interviewForm.requestSubmit();
                }
            }
        });
    }

    // 4. Submit State & Loading Indicator
    if (interviewForm && submitBtn) {
        interviewForm.addEventListener('submit', function (e) {
            const text = answerTextarea ? answerTextarea.value.trim() : '';
            if (text.length < 5) {
                e.preventDefault();
                alert('Please enter a substantive answer before submitting.');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Evaluating Answer with AI...';
        });
    }
});
