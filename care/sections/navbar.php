<?php
// Top bar for the PCIME pages and the adult worklist ($hz_module names the module).
$hz_user_name = isset($_SESSION['name']) ? $_SESSION['name'] : 'login again please.';
$hz_user_post = isset($_SESSION['post']) ? $_SESSION['post'] : '';
$hz_initials  = strtoupper(substr(trim($hz_user_name), 0, 1));
if (preg_match('/\s([A-Za-z])/', trim($hz_user_name), $hz_m)) { $hz_initials .= strtoupper($hz_m[1]); }
?>
<header class="hz-topbar">
	<span class="hz-title"><?= htmlspecialchars(isset($hz_module) ? $hz_module : 'PCIME Module') ?> &nbsp;--&nbsp; <b><?= isset($hz_nav_title) ? htmlspecialchars($hz_nav_title) : (isset($client['age_group']) ? htmlspecialchars($client['age_group']) : (isset($hz_wl) ? 'Worklist' : 'Consultation')) ?></b></span>
	<span class="hz-chip">Medisoft</span>
	<span class="hz-chip"><i class="far fa-calendar-alt"></i>&nbsp; <?= htmlspecialchars($date) ?></span>
	<span class="hz-spacer"></span>
	<a href="../homex.php" class="hz-icon-btn" title="Reception"><i class="fas fa-home"></i></a>
	<!-- Plain click opens the services modal; the href stays real so middle-click,
	     ctrl-click and a JS-less browser still reach the full page. -->
	<a href="../applications1x.php" class="hz-icon-btn" id="hzAppsBtn" title="Clinical Services"
	   aria-haspopup="dialog" aria-controls="hzApps"><i class="fas fa-qrcode"></i></a>
	<!-- 2026-09-25: was a plain (non-clickable) div - now links to the new "My Account"
	     page (care/myaccount.php) so the logged-in user can view/edit their own profile.
	     Built with $hz_shell/$hz_pcmi (same "path from here to care/" variable
	     sections/sidebar.php and the apps-modal <script> tag below already use) so this
	     link resolves correctly whether this navbar is rendered from a care/ page itself
	     or from opd/, cpn/, pcmi/, etc.
	     2026-09-25: "Display the profile in pop up" - js/account-modal.js now
	     intercepts a plain click on this link and opens it in the hzAcctModal
	     popup below instead (an <iframe> at this same href, plus ?embed=1) -
	     the href itself is untouched, so a middle-click, ctrl/cmd-click, or a
	     JS-less browser still lands on the full myaccount.php page. -->
	<a class="hz-user" id="hzAcctBtn" href="<?= htmlspecialchars((isset($hz_shell) ? $hz_shell : (isset($hz_pcmi) ? $hz_pcmi : '')) . 'myaccount.php') ?>" title="My account"
	   aria-haspopup="dialog" aria-controls="hzAcctModal">
		<span class="hz-avatar"><?= htmlspecialchars($hz_initials) ?></span>
		<div>
			<div class="hz-user-name"><?= htmlspecialchars(substr($hz_user_name, 0, 28)) ?></div>
			<div class="hz-user-role"><?= htmlspecialchars($hz_user_post) ?></div>
		</div>
	</a>
	<a href="../logout.php" class="hz-btn hz-btn-primary hz-btn-sm">Logout</a>
</header>

<!-- Services picker. Content is read from applications1x.php at open time, so the
     list of services and their waiting counts stay defined in exactly one place. -->
<div class="hz-apps" id="hzApps" hidden>
	<div class="hz-apps-box" role="dialog" aria-modal="true" aria-labelledby="hzAppsTitle">
		<div class="hz-apps-head">
			<div>
				<h2 id="hzAppsTitle">Clinical Services</h2>
				<p class="hz-apps-sub">Where each service&rsquo;s patients are waiting right now.</p>
			</div>
			<button type="button" class="hz-apps-x" data-apps-close aria-label="Close">&times;</button>
		</div>
		<div class="hz-apps-body" id="hzAppsBody">
			<div class="hz-apps-msg">Loading the services&hellip;</div>
		</div>
		<div class="hz-apps-foot">
			<span class="hz-apps-note" id="hzAppsNote"></span>
			<a href="../applicationsx.php" class="hz-btn hz-btn-sm">All applications</a>
			<a href="../applications1x.php" class="hz-btn hz-btn-sm">Open the full page</a>
			<button type="button" class="hz-btn hz-btn-sm hz-btn-primary" data-apps-close>Close</button>
		</div>
	</div>
</div>
<script src="<?= isset($hz_shell) ? $hz_shell : (isset($hz_pcmi) ? $hz_pcmi : '') ?>js/apps-modal.js?v=6"></script>

<!-- 2026-09-25: "My Account" popup (request: "Display the profile in pop up").
     The body is a plain <iframe> pointed at the same myaccount.php URL the
     badge above already links to (plus ?embed=1) - not markup fetched and
     spliced into this page the way the services grid above is, because
     myaccount.php/change-password.php have real <form>s posting to a
     relative api/save_myaccount.php: splice that markup into THIS document
     and those relative paths would resolve against this page's URL instead
     of myaccount.php's. An iframe keeps its own document/base URL, so
     nothing needs rewriting. See js/account-modal.js and the $hz_embed
     comments in myaccount.php / change-password.php / api/save_myaccount.php. -->
<div class="hz-acctmodal" id="hzAcctModal" hidden>
	<div class="hz-acctmodal-box" role="dialog" aria-modal="true" aria-labelledby="hzAcctModalTitle">
		<div class="hz-acctmodal-head">
			<div>
				<h2 id="hzAcctModalTitle">My Account</h2>
				<p class="hz-acctmodal-sub">Profile, password and security questions.</p>
			</div>
			<button type="button" class="hz-acctmodal-x" data-acct-close aria-label="Close">&times;</button>
		</div>
		<div class="hz-acctmodal-body">
			<div class="hz-acctmodal-msg" id="hzAcctMsg">Loading your account&hellip;</div>
			<iframe id="hzAcctFrame" title="My Account" src="about:blank"></iframe>
		</div>
	</div>
</div>
<script src="<?= isset($hz_shell) ? $hz_shell : (isset($hz_pcmi) ? $hz_pcmi : '') ?>js/account-modal.js?v=1"></script>

<?php require_once __DIR__ . '/../../lang/i18n_tag.php'; ?>
