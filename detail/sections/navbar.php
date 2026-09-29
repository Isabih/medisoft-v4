<?php
/**
 * detail/sections/navbar.php
 *
 * The decorative header bar this file used to render (logo, user name,
 * Kwivuza/Home/Applications/Logout links) was removed here and replaced by
 * medisoft/billing/sections/topbar.php's design-system topbar - this file
 * is exclusive to detail/details.php (confirmed, nothing else includes it),
 * so trimming its presentation is safe. The "Search Patient & Add New
 * Service" / "Not Completed" trigger buttons moved into
 * medisoft/billing/details.php's own page header (same onclick handlers,
 * same global functions from detail/js/navbar.js, unchanged).
 *
 * Everything below (the two modals and their exact ids) is UNCHANGED -
 * detail/js/navbar.js's showSearchPatient()/showPatientNotcomplete()/
 * closeSearchPatient()/closePatientNotcomplete() and all its DOM queries
 * (#search, #results-search, #selected-date-label, #search-container,
 * #payment-summary, #payment-status-body, #viewStatusBtn) still target
 * this exact markup.
 */
?>
<?php
/* 2026-09-29: both dialogs re-dressed in care/worklist.php's worklist
   vocabulary (.hz-wl-dlg-box / .hz-wl-head / .hz-wl-bar / .hz-wl-panel /
   .hz-wl-search / .hz-wl-t) - presentation only. Every id listed above is
   still here and still the one detail/js/navbar.js reads/writes; the roots
   are still shown/hidden through style.display by the same four functions. */
?>
<div id="searchPatient" class="hz-bl-dlg hz-bl-wl" style="display: none;">
	<div class="hz-wl-dlg-box hz-bl-dlg-box" role="dialog" aria-modal="true" aria-labelledby="hzBlSearchTitle">
		<div class="hz-wl-dlg-head">
			<h2 id="hzBlSearchTitle">Search patients</h2>
			<button type="button" class="hz-wl-dlg-x" onclick="closeSearchPatient()" aria-label="Close">&times;</button>
		</div>
		<div class="hz-wl-dlg-body">
			<div class="hz-wl-panel">
				<div class="hz-wl-listhead">
					<span>Find the patient, pick the visit date and the new service, then <b>Go</b></span>
					<div class="hz-wl-searchwrap">
						<svg class="hz-wl-searchico" viewBox="0 0 20 20" aria-hidden="true">
							<circle cx="8.8" cy="8.8" r="5.4"/><path d="m12.8 12.8 4 4"/>
						</svg>
						<input type="search" id="search" class="hz-wl-search" autocomplete="off" spellcheck="false"
							placeholder="Search by Beneficiary Name or Client ID...">
					</div>
				</div>
				<div class="hz-bl-scroll">
					<table class="hz-wl-t hz-bl-t hz-bl-t-search">
						<thead>
							<tr>
								<th>Patient</th>
								<th>NIDA</th>
								<th>Visit date</th>
								<th>Select new service</th>
								<th></th>
							</tr>
						</thead>
						<tbody id="results-search">
							<tr>
								<td colspan="5" class="hz-wl-msg">Start typing to search...</td>
							</tr>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>
<!-- Not Completed: the same popup worklist as Reception -> Waiting List -
     the standard .hz-modal (reception/css/modal.css + reception/js/reception-modals.js,
     opened by billing/details.php's #viewStatusBtn data-modal-open) holding the
     shared .hz-pwl component (reception/css/popup-worklist.css). The DATA is
     still Billing's own: detail/js/navbar.js fills it from
     app/api/payment_status.php, as before. Ids read/written by navbar.js are
     unchanged (#selected-date-label, #payment-summary, #search-container,
     #payment-status-body). -->
<div id="patientNotcomplete" class="hz-modal" hidden role="dialog" aria-modal="true" aria-labelledby="hzBlStatusTitle">
	<div class="hz-modal-box">
		<div class="hz-modal-head">
			<h2 id="hzBlStatusTitle">Not Completed</h2>
			<button type="button" class="hz-modal-x" data-modal-close aria-label="Close">&times;</button>
		</div>
		<div class="hz-modal-body hz-pwl-body">
			<div class="hz-pwl">
				<div class="hz-wl-head">
					<div>
						<!-- navbar.js writes the raw date into #selected-date-label; the
						     readable line next to it is drawn from that same date -->
						<div class="hz-wl-sub"><span id="selected-date-label" hidden></span><span id="hzBlStatusMeta">Rapid Entry</span></div>
					</div>
				</div>

				<!-- service chips: drawn from the same payment-status rows as the list -->
				<div class="hz-pwl-filter">
					<span class="hz-pwl-lbl" id="hzBlSvcLbl">Service</span>
					<div id="hzBlSvcBar" class="hz-wl-bar hz-pwl-svcbar" role="group" aria-labelledby="hzBlSvcLbl"></div>
				</div>
				<div class="hz-pwl-filter">
					<span class="hz-pwl-lbl" id="hzBlPayLbl">Payment status</span>
					<div id="payment-summary" class="hz-wl-bar" role="group" aria-labelledby="hzBlPayLbl"></div>
				</div>

				<div class="hz-wl-panel">
					<div class="hz-wl-listhead">
						<span id="hzBlStatusCaption">Loading&hellip;</span>
						<div id="search-container"></div>
					</div>
					<div class="hz-pwl-scroll">
						<table class="hz-wl-t hz-bl-t-status">
							<thead>
								<tr>
									<th class="hz-wl-tok">#</th>
									<th>Patient</th>
									<th>Insurance</th>
									<th>Service</th>
									<th class="hz-wl-waitc">Served at</th>
									<th>Payment</th>
									<th></th>
								</tr>
							</thead>
							<tbody id="payment-status-body">
								<tr><td colspan="7" class="hz-wl-msg">Loading the list&hellip;</td></tr>
							</tbody>
						</table>
					</div>
					<div class="hz-wl-foot" id="hzBlStatusFoot" hidden></div>
				</div>
			</div>
		</div>
	</div>
</div>
