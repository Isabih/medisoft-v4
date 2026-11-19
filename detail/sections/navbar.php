<?php
/**
 * detail/sections/navbar.php
 *
 * The decorative header bar this file used to render (logo, user name,
 * Kwivuza/Home/Applications/Logout links) was removed here and replaced by
 * medisoft/billing/sections/topbar.php's design-system topbar - this file
 * is exclusive to billing/details.php (Rapid Entry), the only page that
 * includes it. Its "Search Patient & Add New Service" trigger lives in
 * billing/details.php's page header (same onclick, same global function
 * from detail/js/navbar.js).
 *
 * What is left here is the Search Patients dialog: detail/js/navbar.js's
 * showSearchPatient()/closeSearchPatient() and its DOM queries (#search,
 * #results-search) target this exact markup.
 *
 * The former "Not Completed" (payment status) list is gone: Rapid Entry
 * opens the one shared Waiting List (reception/sections/waiting-list.php),
 * the same component, data and Billing links as Reception -> BILLING.
 */
?>
<?php
/* 2026-09-29: the dialog re-dressed in care/worklist.php's worklist
   vocabulary (.hz-wl-dlg-box / .hz-wl-head / .hz-wl-panel / .hz-wl-search /
   .hz-wl-t) - presentation only. Every id listed above is still here and
   still the one detail/js/navbar.js reads/writes; the root is still shown/
   hidden through style.display by showSearchPatient()/closeSearchPatient(). */
?>
<div id="searchPatient" class="hz-bl-dlg" style="display: none;">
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
