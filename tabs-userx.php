<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Users Tabs</title>
  <link rel="stylesheet" href="assets/css/bootstrap.min.css">
  <style>
    body {
      margin: 0;
      background: #f7faff;
    }

    .tabs-shell {
      padding: 0.75rem;
    }

    .tabs-card {
      border: 1px solid #d7e7ff;
      border-radius: 12px;
      overflow: hidden;
      background: #fff;
      box-shadow: 0 8px 20px rgba(15, 38, 72, 0.08);
    }

    .tabs-nav {
      padding: 0.6rem 0.6rem 0;
      background: #f2f7ff;
      border-bottom: 1px solid #d7e7ff;
    }

    .tabs-nav .nav-link {
      font-weight: 600;
      color: #133660;
      border-radius: 8px 8px 0 0;
      border: 1px solid transparent;
      margin-right: 0.35rem;
    }

    .tabs-nav .nav-link.active {
      color: #0d6efd;
      background: #fff;
      border-color: #d7e7ff #d7e7ff #fff;
    }

    .tabs-body {
      padding: 0.6rem;
    }

    .panel-frame {
      width: 100%;
      height: 540px;
      border: 0;
      border-radius: 8px;
      background: #fff;
    }

    @media (max-width: 768px) {
      .panel-frame {
        height: 500px;
      }
    }
  </style>
</head>
<body>
  <!-- <div class="tabs-shell"> -->
    <!-- <div class="tabs-card"> -->
      <div class="tabs-nav">
        <ul class="nav nav-tabs" id="userControlTabs" role="tablist">
          <li class="nav-item" role="presentation">
            <button class="nav-link active" id="new-user-tab" data-bs-toggle="tab" data-bs-target="#new-user-pane" type="button" role="tab" aria-controls="new-user-pane" aria-selected="true">NEW USER</button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="existing-tab" data-bs-toggle="tab" data-bs-target="#existing-pane" type="button" role="tab" aria-controls="existing-pane" aria-selected="false">EXISTING</button>
          </li>
          <li class="nav-item" role="presentation">
            <button class="nav-link" id="verification-tab" data-bs-toggle="tab" data-bs-target="#verification-pane" type="button" role="tab" aria-controls="verification-pane" aria-selected="false">VERIFICATION ACCESS</button>
          </li>
        </ul>
      </div>

      <div class="tabs-body">
        <div class="tab-content" id="userControlTabsContent">
          <div class="tab-pane fade show active" id="new-user-pane" role="tabpanel" aria-labelledby="new-user-tab" tabindex="0">
            <iframe class="panel-frame" src="adduser.php" title="New User"></iframe>
          </div>
          <div class="tab-pane fade" id="existing-pane" role="tabpanel" aria-labelledby="existing-tab" tabindex="0">
            <iframe class="panel-frame" src="usermanagerx.php" title="Existing Users"></iframe>
          </div>
          <div class="tab-pane fade" id="verification-pane" role="tabpanel" aria-labelledby="verification-tab" tabindex="0">
            <iframe class="panel-frame" src="veraccess.php" title="Verification Access"></iframe>
          </div>
        </div>
      </div>
    <!-- </div> -->
  <!-- </div> -->

  <script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
