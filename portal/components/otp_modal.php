<!-- OTP Modal Component -->
<style>
    /* OTP Modal Styles */
    .otp-modal-backdrop {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 9998;
        animation: fadeIn 0.3s ease;
    }

    .otp-modal {
        display: none;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background-color: white;
        border-radius: 16px;
        padding: 40px;
        max-width: 480px;
        width: 90%;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        z-index: 9999;
        animation: slideIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translate(-50%, -45%);
        }
        to {
            opacity: 1;
            transform: translate(-50%, -50%);
        }
    }

    .otp-modal.show {
        display: block;
    }

    .otp-modal-backdrop.show {
        display: block;
    }

    .otp-modal-close {
        position: absolute;
        top: 20px;
        right: 20px;
        background: none;
        border: none;
        font-size: 24px;
        color: #718096;
        cursor: pointer;
        width: 32px;
        height: 32px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 4px;
        transition: all 0.2s ease;
    }

    .otp-modal-close:hover {
        background-color: #F7FAFC;
        color: #2D3748;
    }

    .otp-icon-container {
        width: 64px;
        height: 64px;
        background-color: #E8F0FF;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 24px;
    }

    .otp-icon-container i {
        font-size: 28px;
        color: #5B8DEF;
    }

    .otp-modal-title {
        font-size: 24px;
        font-weight: 700;
        color: #2D3748;
        text-align: center;
        margin-bottom: 12px;
    }

    .otp-modal-description {
        font-size: 14px;
        color: #718096;
        text-align: center;
        margin-bottom: 8px;
    }

    .otp-modal-email {
        font-size: 14px;
        font-weight: 600;
        color: #2D3748;
        text-align: center;
        margin-bottom: 24px;
    }

    .otp-inputs-container {
        display: flex;
        gap: 12px;
        justify-content: center;
        margin-bottom: 16px;
    }

    .otp-input {
        width: 56px;
        height: 56px;
        text-align: center;
        font-size: 24px;
        font-weight: 600;
        border: 2px solid #E2E8F0;
        border-radius: 8px;
        font-family: 'Lato', sans-serif;
        transition: all 0.2s ease;
    }

    .otp-input:focus {
        outline: none;
        border-color: #5B8DEF;
        box-shadow: 0 0 0 3px rgba(91, 141, 239, 0.1);
    }

    .otp-input.filled {
        border-color: #5B8DEF;
        background-color: #F7FAFC;
    }

    .otp-input.error {
        border-color: #E53E3E;
    }

    .otp-timer {
        font-size: 14px;
        color: #718096;
        text-align: center;
        margin-bottom: 12px;
    }

    .otp-timer span {
        font-weight: 600;
        color: #2D3748;
    }

    .otp-resend {
        font-size: 14px;
        color: #718096;
        text-align: center;
        margin-bottom: 24px;
    }

    .otp-resend button {
        background: none;
        border: none;
        color: #5B8DEF;
        font-weight: 600;
        cursor: pointer;
        text-decoration: underline;
        padding: 0;
    }

    .otp-resend button:hover {
        color: #4372CE;
    }

    .otp-resend button:disabled {
        color: #CBD5E0;
        cursor: not-allowed;
        text-decoration: none;
    }

    .otp-modal-buttons {
        display: flex;
        gap: 12px;
    }

    .otp-btn {
        flex: 1;
        height: 48px;
        border-radius: 8px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        border: none;
    }

    .otp-btn-cancel {
        background-color: transparent;
        color: #718096;
        border: 1px solid #E2E8F0;
    }

    .otp-btn-cancel:hover {
        background-color: #F7FAFC;
    }

    .otp-btn-confirm {
        background-color: #5B8DEF;
        color: white;
    }

    .otp-btn-confirm:hover {
        background-color: #4372CE;
        box-shadow: 0 4px 12px rgba(91, 141, 239, 0.3);
    }

    .otp-btn-confirm:disabled {
        background-color: #CBD5E0;
        cursor: not-allowed;
    }

    .otp-error-message {
        color: #E53E3E;
        font-size: 14px;
        text-align: center;
        margin-top: 12px;
        display: none;
    }

    .otp-error-message.show {
        display: block;
    }

    @media (max-width: 480px) {
        .otp-modal {
            padding: 32px 24px;
        }

        .otp-inputs-container {
            gap: 8px;
        }

        .otp-input {
            width: 48px;
            height: 48px;
            font-size: 20px;
        }
    }
</style>

<!-- OTP Modal HTML -->
<div class="otp-modal-backdrop" id="otpModalBackdrop"></div>
<div class="otp-modal" id="otpModal">
    <button class="otp-modal-close" id="otpModalClose">&times;</button>

    <div class="otp-icon-container">
        <i class="fas fa-envelope"></i>
    </div>

    <h2 class="otp-modal-title">Please check your email</h2>
    <p class="otp-modal-description">We have sent a 6-digit code to the email</p>
    <p class="otp-modal-email" id="otpEmailDisplay"></p>

    <div class="otp-inputs-container">
        <input type="text" maxlength="1" class="otp-input" id="otp1" data-index="0">
        <input type="text" maxlength="1" class="otp-input" id="otp2" data-index="1">
        <input type="text" maxlength="1" class="otp-input" id="otp3" data-index="2">
        <input type="text" maxlength="1" class="otp-input" id="otp4" data-index="3">
        <input type="text" maxlength="1" class="otp-input" id="otp5" data-index="4">
        <input type="text" maxlength="1" class="otp-input" id="otp6" data-index="5">
    </div>

    <div class="otp-timer">
        Code expires in: <span id="otpTimerDisplay">14:55</span>
    </div>

    <div class="otp-resend">
        Didn't get a code? <button type="button" id="otpResendBtn" disabled>Click to resend</button>
    </div>

    <div class="otp-error-message" id="otpErrorMessage"></div>

    <div class="otp-modal-buttons">
        <button type="button" class="otp-btn otp-btn-cancel" id="otpCancelBtn">Cancel</button>
        <button type="button" class="otp-btn otp-btn-confirm" id="otpConfirmBtn" disabled>Confirm</button>
    </div>
</div>

<script>
// OTP Modal JavaScript
(function() {
    let otpTimer;
    let resendTimer;
    let currentEmail = '';
    let currentRole = 'parent'; // Default role
    let timeRemaining = 900; // 15 minutes in seconds
    let resendTimeRemaining = 60; // 1 minute before resend is enabled

    const modal = document.getElementById('otpModal');
    const backdrop = document.getElementById('otpModalBackdrop');
    const closeBtn = document.getElementById('otpModalClose');
    const cancelBtn = document.getElementById('otpCancelBtn');
    const confirmBtn = document.getElementById('otpConfirmBtn');
    const resendBtn = document.getElementById('otpResendBtn');
    const emailDisplay = document.getElementById('otpEmailDisplay');
    const timerDisplay = document.getElementById('otpTimerDisplay');
    const errorMessage = document.getElementById('otpErrorMessage');
    const otpInputs = document.querySelectorAll('.otp-input');

    // Show modal function - NOW ACCEPTS ROLE PARAMETER
    window.showOTPModal = function(email, role = 'parent') {
        currentEmail = email;
        currentRole = role; // Store the role
        emailDisplay.textContent = email;
        modal.classList.add('show');
        backdrop.classList.add('show');
        document.body.style.overflow = 'hidden';

        console.log('OTP Modal opened for:', email, 'Role:', role); // Debug log

        // Focus first input
        otpInputs[0].focus();

        // Start timers
        startExpiryTimer();
        startResendTimer();
    };

    // Hide modal function
    function hideOTPModal() {
        modal.classList.remove('show');
        backdrop.classList.remove('show');
        document.body.style.overflow = '';
        resetOTPInputs();
        clearTimers();
        errorMessage.classList.remove('show');
    }

    // Reset OTP inputs
    function resetOTPInputs() {
        otpInputs.forEach(input => {
            input.value = '';
            input.classList.remove('filled', 'error');
        });
        confirmBtn.disabled = true;
    }

    // Clear timers
    function clearTimers() {
        if (otpTimer) clearInterval(otpTimer);
        if (resendTimer) clearInterval(resendTimer);
        timeRemaining = 900;
        resendTimeRemaining = 60;
    }

    // Start expiry timer
    function startExpiryTimer() {
        updateTimerDisplay();
        otpTimer = setInterval(() => {
            timeRemaining--;
            updateTimerDisplay();

            if (timeRemaining <= 0) {
                clearInterval(otpTimer);
                showError('OTP code has expired. Please request a new one.');
                disableOTPInputs();
            }
        }, 1000);
    }

    // Update timer display
    function updateTimerDisplay() {
        const minutes = Math.floor(timeRemaining / 60);
        const seconds = timeRemaining % 60;
        timerDisplay.textContent = `${minutes}:${seconds.toString().padStart(2, '0')}`;
    }

    // Start resend timer
    function startResendTimer() {
        resendBtn.disabled = true;
        resendTimer = setInterval(() => {
            resendTimeRemaining--;

            if (resendTimeRemaining <= 0) {
                clearInterval(resendTimer);
                resendBtn.disabled = false;
                resendTimeRemaining = 60;
            }
        }, 1000);
    }

    // OTP input handling
    otpInputs.forEach((input, index) => {
        input.addEventListener('input', function(e) {
            const value = e.target.value;

            // Only allow numbers
            if (!/^\d*$/.test(value)) {
                e.target.value = '';
                return;
            }

            if (value) {
                e.target.classList.add('filled');
                e.target.classList.remove('error');

                // Move to next input
                if (index < otpInputs.length - 1) {
                    otpInputs[index + 1].focus();
                }

                // Check if all inputs are filled
                checkOTPComplete();
            } else {
                e.target.classList.remove('filled');
            }
        });

        // Handle backspace
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Backspace' && !e.target.value && index > 0) {
                otpInputs[index - 1].focus();
                otpInputs[index - 1].value = '';
                otpInputs[index - 1].classList.remove('filled');
                checkOTPComplete();
            }
        });

        // Handle paste
        input.addEventListener('paste', function(e) {
            e.preventDefault();
            const pastedData = e.clipboardData.getData('text').replace(/\D/g, '').slice(0, 6);

            pastedData.split('').forEach((char, i) => {
                if (otpInputs[i]) {
                    otpInputs[i].value = char;
                    otpInputs[i].classList.add('filled');
                }
            });

            checkOTPComplete();
        });
    });

    // Check if OTP is complete
    function checkOTPComplete() {
        const otp = Array.from(otpInputs).map(input => input.value).join('');
        confirmBtn.disabled = otp.length !== 6;
    }

    // Get OTP value
    function getOTPValue() {
        return Array.from(otpInputs).map(input => input.value).join('');
    }

    // Show error
    function showError(message) {
        errorMessage.textContent = message;
        errorMessage.classList.add('show');
        otpInputs.forEach(input => input.classList.add('error'));
    }

    // Disable OTP inputs
    function disableOTPInputs() {
        otpInputs.forEach(input => input.disabled = true);
        confirmBtn.disabled = true;
    }

    // Close button
    closeBtn.addEventListener('click', hideOTPModal);
    cancelBtn.addEventListener('click', hideOTPModal);
    backdrop.addEventListener('click', hideOTPModal);

    // Confirm button
    confirmBtn.addEventListener('click', function() {
        const otp = getOTPValue();
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';
        errorMessage.classList.remove('show');

        console.log('Verifying OTP:', otp, 'for email:', currentEmail, 'role:', currentRole); // Debug log

        // Send OTP verification request WITH ROLE PARAMETER
        fetch('verify_otp_handler.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `email=${encodeURIComponent(currentEmail)}&otp=${otp}&role=${encodeURIComponent(currentRole)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Success - redirect to login or dashboard
                window.location.href = data.redirectUrl || 'index.php';
            } else {
                showError(data.message || 'Invalid OTP code. Please try again.');
                confirmBtn.disabled = false;
                confirmBtn.textContent = 'Confirm';
            }
        })
        .catch(error => {
            showError('Verification failed. Please try again.');
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Confirm';
            console.error('OTP verification error:', error);
        });
    });

    // Resend button
    resendBtn.addEventListener('click', function() {
        resendBtn.disabled = true;
        resendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';

        // Send resend request WITH ROLE PARAMETER
        fetch('resend_otp.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `email=${encodeURIComponent(currentEmail)}&role=${encodeURIComponent(currentRole)}`
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                // Reset OTP inputs and timers
                resetOTPInputs();
                timeRemaining = 900;
                clearTimers();
                startExpiryTimer();
                startResendTimer();
                resendBtn.textContent = 'Click to resend';
                errorMessage.classList.remove('show');
            } else {
                showError(data.message || 'Failed to resend code. Please try again.');
                resendBtn.disabled = false;
                resendBtn.textContent = 'Click to resend';
            }
        })
        .catch(error => {
            showError('Failed to resend code. Please try again.');
            resendBtn.disabled = false;
            resendBtn.textContent = 'Click to resend';
            console.error('Resend OTP error:', error);
        });
    });
})();
</script>
