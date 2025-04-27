<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Login Automator</title>
</head>
<body>

<h1>Kwivuza Login Automation</h1>
<input type="text" id="phoneNumberInput" placeholder="Enter your phone number">
<button id="startLogin">Start Login</button>

<script>
async function loginAndWaitManualOTP(phone) {
  // Navigate to login page
  window.location.href = 'https://kwivuza.rssb.rw/rw/auth/login';

  // Wait for the page to load
  await new Promise(resolve => setTimeout(resolve, 3000)); // 3 seconds delay (adjust if needed)

  // Fill in the phone number
  const phoneInput = document.querySelector('input[name=phoneNumber]');
  if (phoneInput) {
    phoneInput.value = phone;
    phoneInput.dispatchEvent(new Event('input', { bubbles: true }));
  } else {
    console.error('❌ Phone input not found!');
    return;
  }

  alert('📲 Please manually enter the OTP and complete login.\n\n⏳ After login, your session will be saved.');

  // Wait for the URL to change after login
  const originalURL = window.location.href;

  const checkLoginInterval = setInterval(() => {
    if (window.location.href !== originalURL) {
      clearInterval(checkLoginInterval);
      console.log('✅ Successfully logged in!');

      // Save session info to localStorage
      const sessionInfo = {
        loggedIn: true,
        loginTime: new Date().toISOString(),
        currentURL: window.location.href
      };
      localStorage.setItem('sessionInfo', JSON.stringify(sessionInfo));

      console.log('📝 Session info saved to localStorage.');
    }
  }, 1000); // check every second
}

document.getElementById('startLogin').addEventListener('click', () => {
  const phone = document.getElementById('phoneNumberInput').value;
  if (!phone) {
    alert('❌ Please enter a phone number!');
    return;
  }
  loginAndWaitManualOTP(phone);
});
</script>

</body>
</html>
