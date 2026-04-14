<?php include(__DIR__ . '/head.php'); ?>
<title>.::USERS::.</title>
<?php include(__DIR__ . '/navbar.php'); ?>

<style>
  :root {
    --users-bg-start: #f7fbff;
    --users-bg-end: #eaf4ff;
    --users-primary: #0b5ed7;
    --users-border: #d4e6ff;
    --users-text: #10243e;
  }

  .users-page {
    padding: 1.25rem 0 2rem;
    min-height: calc(100vh - 120px);
    background: linear-gradient(135deg, var(--users-bg-start), var(--users-bg-end));
  }

  .users-shell {
    border: 1px solid var(--users-border);
    border-radius: 16px;
    background: #ffffff;
    box-shadow: 0 10px 30px rgba(16, 36, 62, 0.12);
    overflow: hidden;
  }

  .users-shell-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.85rem 1.1rem;
    border-bottom: 1px solid var(--users-border);
    background: linear-gradient(95deg, #ffffff, #f4f9ff);
  }

  .users-title {
    margin: 0;
    font-size: 1rem;
    font-weight: 700;
    letter-spacing: 0.02em;
    color: var(--users-text);
  }

  .users-badge {
    padding: 0.2rem 0.55rem;
    font-size: 0.76rem;
    font-weight: 700;
    border-radius: 999px;
    color: #ffffff;
    background: var(--users-primary);
  }

  .users-frame-wrap {
    height: calc(100vh - 220px);
    min-height: 560px;
  }

  .users-frame {
    width: 100%;
    height: 100%;
    border: 0;
    display: block;
    background: #ffffff;
  }

  @media (max-width: 768px) {
    .users-page {
      padding: 0.75rem 0 1rem;
    }

    .users-frame-wrap {
      min-height: 500px;
      height: calc(100vh - 210px);
    }
  }
</style>

<!-- <div class="users-page"> -->
  <div class="container-fluid px-3 px-lg-4 mt-5">
    <section class="users-shell border border-primary">
      <header class="users-shell-header">
        <h1 class="users-title">User Control Panel</h1>
        <span class="users-badge">USERS</span>
      </header>
      <div class="users-frame-wrap">
        <iframe class="users-frame" src="tabs-userx.php" title="Users"></iframe>
      </div>
    </section>
  </div>
<!-- </div> -->

<?php include(__DIR__ . '/foot.php'); ?>
