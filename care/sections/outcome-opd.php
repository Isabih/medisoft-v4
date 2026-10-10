<?php
/**
 * care/sections/outcome-opd.php — the visit outcome block (Résultat A/H/R/C/D) of the OPD-style
 * consultation pages (7 Oct 2026, code quality pass phase 3; it was copied in opd/opd-adult.php and cpn/cpn.php).
 *
 * Five radios, ids pcm21–pcm25, name outcome_selection — the ids the host endpoint
 * APIs/opd/updateOutcomeSelection.php keys on (21 Ambulatoire · 22 Hospitalisé · 23 Référé ·
 * 24 Contre-référé · 25 Décédé). Saving and the restore-on-load are done by care/js/host-outcome.js,
 * which reads the visit from the data-* attributes below; the care modal moves the block into its
 * Outcome step. PCIME keeps its own block (the host's checkbox endpoint APIs/pcm/updateOutcome.php).
 *
 * Needs from the page: $date_opd (visit date), $code (patient id), $service (service id).
 */
?>
                <div class="hz-outcome" id="hzOutcome" data-date="<?= htmlspecialchars($date_opd) ?>" data-client="<?= htmlspecialchars($code) ?>" data-service="<?= htmlspecialchars($service) ?>">
                    <span class="hz-outcome-label">Résultat / outcome <small class="hz-req">required</small></span>
                    <label class="hz-outcome-opt"><b>A</b> Ambulatoire <input type="radio" name="outcome_selection" id="pcm21" value="21"></label>
                    <label class="hz-outcome-opt"><b>H</b> Hospitalisé <input type="radio" name="outcome_selection" id="pcm22" value="22"></label>
                    <label class="hz-outcome-opt"><b>R</b> Référé <input type="radio" name="outcome_selection" id="pcm23" value="23"></label>
                    <label class="hz-outcome-opt"><b>C</b> Contre-référé <input type="radio" name="outcome_selection" id="pcm24" value="24"></label>
                    <label class="hz-outcome-opt"><b>D</b> Décédé <input type="radio" name="outcome_selection" id="pcm25" value="25"></label>
                </div>
