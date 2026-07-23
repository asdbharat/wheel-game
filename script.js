document.addEventListener('DOMContentLoaded', () => {
    const balanceAmountEl = document.getElementById('balanceAmount');
    const betAmountEl = document.getElementById('betAmount');
    const spinBtn = document.getElementById('spinBtn');
    const wheel = document.getElementById('wheel');
    const messageArea = document.getElementById('messageArea');

    let currentBalance = 0;
    let currentRotation = 0;
    let isSpinning = false;

    // Fetch initial balance
    fetch('backend/user.php')
        .then(res => res.json())
        .then(data => {
            if (data.error === "Unauthorized" || data.error === "User not found") {
                window.location.href = 'login.html';
                return;
            }
            if (data.balance !== undefined) {
                currentBalance = data.balance;
                updateBalanceDisplay(currentBalance);
                document.getElementById('userInfo').textContent = data.username.toUpperCase();
            } else {
                showMessage("Error loading user data.", "red");
            }
        })
        .catch(err => {
            console.error(err);
            showMessage("Failed to connect to server.", "red");
        });

    // Add Auth events
    document.getElementById('logoutBtn').addEventListener('click', async () => {
        await fetch('backend/logout.php');
        window.location.href = 'login.html';
    });

    const pwdModal = document.getElementById('pwdModal');
    document.getElementById('changePwdBtn').addEventListener('click', () => {
        pwdModal.style.display = 'flex';
    });
    document.getElementById('closePwdBtn').addEventListener('click', () => {
        pwdModal.style.display = 'none';
    });
    document.getElementById('savePwdBtn').addEventListener('click', async () => {
        const newPwd = document.getElementById('newPwdInput').value;
        if(!newPwd) return;
        try {
            const res = await fetch('backend/change_password.php', {
                method: 'POST',
                headers: {'Content-Type':'application/json'},
                body: JSON.stringify({new_password: newPwd})
            });
            const data = await res.json();
            if(data.success) {
                alert('Password changed successfully');
                pwdModal.style.display = 'none';
                document.getElementById('newPwdInput').value = '';
            } else {
                alert(data.error);
            }
        } catch(e) {
            alert('Error changing password');
        }
    });

    spinBtn.addEventListener('click', async () => {
        if (isSpinning) return;
        
        const bet = parseFloat(betAmountEl.value);
        if (isNaN(bet) || bet <= 0) {
            showMessage("Please enter a valid bet amount.", "red");
            return;
        }

        if (bet > currentBalance) {
            showMessage("Insufficient balance!", "red");
            return;
        }

        // Disable UI
        isSpinning = true;
        spinBtn.disabled = true;
        showMessage("Spinning... Good luck!", "var(--neon-blue)");

        try {
            const response = await fetch('backend/spin.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ bet_amount: bet })
            });

            const data = await response.json();

            if (data.error) {
                if (data.error === "Unauthorized") {
                    window.location.href = 'login.html';
                    return;
                }
                showMessage(data.error, "red");
                resetUI();
                return;
            }

            // data.segment is 0 to 7
            // Segments are 45 degrees wide.
            // Segment 0 is 0-45deg. Middle of segment 0 is 22.5deg clockwise from top.
            // To bring segment X to the top (0deg), we rotate by: 360 - (X * 45 + 22.5)
            const targetSegment = data.segment;
            const segmentAngle = 360 / 8; // 45
            const targetDeg = 360 - (targetSegment * segmentAngle + (segmentAngle / 2));
            
            // Spin at least 5 full circles
            const extraSpins = 360 * 5;
            
            // Calculate new total rotation
            // We want the wheel to land exactly at targetDeg on its final revolution
            const currentMod = currentRotation % 360;
            currentRotation += (360 - currentMod) + extraSpins + targetDeg;

            // Apply rotation
            wheel.style.transform = `rotate(${currentRotation}deg)`;

            // Wait for transition to finish (5 seconds)
            setTimeout(() => {
                currentBalance = data.new_balance;
                updateBalanceDisplay(currentBalance);
                
                if (data.win_amount > 0) {
                    showMessage(`YOU WON $${data.win_amount.toFixed(2)}!`, "var(--neon-green)");
                } else {
                    showMessage(`You lost $${bet.toFixed(2)}. Try again!`, "var(--neon-pink)");
                }
                
                resetUI();
            }, 5000);

        } catch (err) {
            console.error(err);
            showMessage("An error occurred.", "red");
            resetUI();
        }
    });

    function updateBalanceDisplay(amount) {
        balanceAmountEl.textContent = amount.toFixed(2);
        balanceAmountEl.classList.add('update');
        setTimeout(() => {
            balanceAmountEl.classList.remove('update');
        }, 300);
    }

    function showMessage(msg, color) {
        messageArea.textContent = msg;
        messageArea.style.color = color;
        messageArea.style.textShadow = `0 0 10px ${color}`;
    }

    function resetUI() {
        isSpinning = false;
        spinBtn.disabled = false;
    }
});
