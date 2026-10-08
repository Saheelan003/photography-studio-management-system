<?php require_once __DIR__ . '/includes/role.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="stylesheet" href="public/assets/admin.css">
  <title>Light Studios - Profile</title>
  <style>
    body { min-height: 100vh; }
    .profile-topbar {
      min-height: 78px;
      display: flex;
      align-items: center;
      padding: 10px 42px;
      background: #f5f5fa;
    }
    .profile-brand-wrap { display:flex; flex-direction:column; align-items:center; gap:4px; }
    .profile-company-logo { width:48px; height:48px; object-fit:contain; border-radius:50%; }
    .profile-brand {
      font-size: 1.3rem;
      line-height: 1;
      font-weight: 700;
      letter-spacing: .4px;
      text-transform: lowercase;
      color: #1a1a1a;
    }
    .profile-page {
      min-height: calc(100vh - 78px);
      display: flex;
      flex-direction: column;
      align-items: center;
      padding: 42px 20px 70px;
    }
    .profile-heading {
      width: min(760px, 100%);
      text-align: center;
      margin-bottom: 24px;
    }
    .profile-heading h1 {
      margin: 0;
      font-size: 2rem;
      color: #1a1a1a;
    }
    .profile-heading p {
      margin: 8px 0 0;
      color: #777;
      font-size: .92rem;
    }
    .profile-card {
      width: min(760px, 100%);
      background: #fff;
      border-radius: 18px;
      box-shadow: -10px -10px 30px 0 #fff, 10px 10px 30px 0 #1d0dca17;
      padding: 32px 38px;
    }
    .avatar-row {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 20px;
      margin-bottom: 30px;
    }
    .avatar-preview {
      width: 100px;
      height: 100px;
      border-radius: 50%;
      object-fit: cover;
      background: #f0f0fa;
      border: 2px solid #e5e5f0;
    }
    .avatar-actions { text-align: left; }
    .avatar-actions input[type="file"] { display: none; }
    .avatar-actions label {
      display: inline-block;
      cursor: pointer;
      background: #eaf2fe;
      color: #1a73e8;
      font-weight: 700;
      font-size: .85rem;
      padding: 9px 15px;
      border-radius: 7px;
    }
    .avatar-actions label:hover { background: #d7e7fd; }
    .avatar-actions .hint {
      display: block;
      margin-top: 7px;
      font-size: .75rem;
      color: #999;
    }
    #profile-form { display: flex; flex-direction: column; gap: 18px; }
    .profile-form-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 18px;
    }
    #profile-form .form-field label {
      display: block;
      font-size: .82rem;
      margin-bottom: 7px;
      color: #555;
      font-weight: 700;
    }
    #profile-form input, #profile-form textarea {
      width: 100%;
      padding: 12px 14px;
      border: 0;
      border-radius: 10px;
      background: #f5f5fa;
      box-shadow: inset -4px -4px 10px 0 #fff, inset 4px 4px 10px 0 #1d0dca17;
      font-family: inherit;
      font-size: .9rem;
      outline: none;
    }
    #profile-form input:focus, #profile-form textarea:focus {
      box-shadow: inset -2px -2px 6px 0 #fff, inset 2px 2px 6px 0 #1a73e855;
    }
    #profile-form textarea { resize: vertical; min-height: 110px; }
    .profile-actions {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 12px;
      margin-top: 4px;
      flex-wrap: wrap;
    }
    .profile-nav-btn {
      display: inline-block;
      text-decoration: none;
      border-radius: 8px;
      padding: 11px 24px;
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
    }
    .back-profile-btn { background: #eef1f7; color: #333; }
    .back-profile-btn:hover { background: #e1e5ed; }
    .logout-profile-btn { background: #dc3545; color: #fff; }
    .logout-profile-btn:hover { background: #b02a37; }
    .save-profile-btn {
      border: 0;
      border-radius: 8px;
      padding: 11px 24px;
      background: #1a73e8;
      color: #fff;
      cursor: pointer;
      font-weight: 700;
      font-family: inherit;
    }
    .save-profile-btn:hover { background: #1558b0; }
    #save-status { font-size: .85rem; color: #1c8b4c; display: none; font-weight: 600; }
    @media (max-width: 650px) {
      .profile-topbar { padding: 0 20px; }
      .profile-page { padding: 30px 14px 50px; }
      .profile-card { padding: 25px 20px; }
      .profile-form-grid { grid-template-columns: 1fr; }
      .avatar-row { flex-direction: column; text-align: center; }
      .avatar-actions { text-align: center; }
    }
  </style>
</head>
<body>
  <header class="profile-topbar">
    <div class="profile-brand-wrap"><img class="profile-company-logo" src="assets/Icons/Frame 1.png" alt="Light Studios logo"><div class="profile-brand">light studios</div></div>
  </header>

  <main class="profile-page">
    <div class="profile-heading">
      <h1>My Profile</h1>
      <p>Update your personal information and profile photo.</p>
    </div>

    <section class="profile-card">
      <div class="avatar-row">
        <img id="avatar-preview" class="avatar-preview" src="assets/Icons/unknown.png" alt="Profile picture">
        <div class="avatar-actions">
          <label for="avatar-input">Change Photo</label>
          <input type="file" id="avatar-input" accept="image/*">
          <span class="hint">JPG or PNG, saved on this device.</span>
        </div>
      </div>

      <form id="profile-form">
        <div class="profile-form-grid">
          <div class="form-field">
            <label for="profile-name">Full Name</label>
            <input type="text" id="profile-name" name="name" placeholder="Your name">
          </div>
          <div class="form-field">
            <label for="profile-email">Email</label>
            <input type="email" id="profile-email" name="email" placeholder="you@example.com">
          </div>
        </div>

        <div class="profile-form-grid">
          <div class="form-field">
            <label for="profile-phone">Phone</label>
            <input type="text" id="profile-phone" name="phone" placeholder="Phone number">
          </div>
          <div class="form-field">
            <label for="profile-details-short">Profile Type</label>
            <input type="text" id="profile-details-short" placeholder="Administrator / Staff / Photographer" value="Administrator">
          </div>
        </div>

        <div class="form-field">
          <label for="profile-details">More Details</label>
          <textarea id="profile-details" name="details" placeholder="Anything else you'd like on your profile (address, preferences, notes)..."></textarea>
        </div>

        <div class="profile-actions">
          <button type="submit" class="save-profile-btn">Save Profile</button>
          <a href="dashboard.php" class="profile-nav-btn back-profile-btn">← Back</a>
          <a href="logout.php" class="profile-nav-btn logout-profile-btn" onclick="return confirm('Are you sure you want to logout?')">Logout</a>
          <span id="save-status">Saved &#10003;</span>
        </div>
      </form>
    </section>
  </main>

  <script>
    (function () {
      const STORAGE_KEY = "userProfile";
      const avatarPreview = document.getElementById("avatar-preview");
      const avatarInput = document.getElementById("avatar-input");
      const form = document.getElementById("profile-form");
      const saveStatus = document.getElementById("save-status");
      let avatarDataUrl = "";

      function loadProfile() {
        let profile = {};
        try { profile = JSON.parse(localStorage.getItem(STORAGE_KEY) || "{}"); }
        catch { profile = {}; }
        document.getElementById("profile-name").value = profile.name || "";
        document.getElementById("profile-email").value = profile.email || "";
        document.getElementById("profile-phone").value = profile.phone || "";
        document.getElementById("profile-details").value = profile.details || "";
        if (profile.avatar) {
          avatarDataUrl = profile.avatar;
          avatarPreview.src = profile.avatar;
        }
      }

      avatarInput.addEventListener("change", () => {
        const file = avatarInput.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = () => { avatarDataUrl = reader.result; avatarPreview.src = avatarDataUrl; };
        reader.readAsDataURL(file);
      });

      form.addEventListener("submit", (e) => {
        e.preventDefault();
        const profile = {
          name: document.getElementById("profile-name").value.trim(),
          email: document.getElementById("profile-email").value.trim(),
          phone: document.getElementById("profile-phone").value.trim(),
          details: document.getElementById("profile-details").value.trim(),
          avatar: avatarDataUrl
        };
        localStorage.setItem(STORAGE_KEY, JSON.stringify(profile));
        saveStatus.style.display = "inline";
        setTimeout(() => (saveStatus.style.display = "none"), 2000);
      });

      loadProfile();
    })();
  </script>
</body>
</html>
