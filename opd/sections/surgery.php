<?php
/**
 * Surgical records markup (opd/surgery.php, service 8 only). Hidden until care/js/surgery-modal.js moves these
 * sections into step 4 (labelled Surgical Records) as an internal sidebar. Nothing here is a primary tab.
 * Codes and checklist items come from care/config/sg-catalogue.json. Nothing is prefilled.
 *   data-sg-store="proc"     a field of the selected procedure (sg_procedure)
 *   data-sg-store="history"  the shared clinical history (care_visit_history)
 *   data-sg-store="check"    a safety-checklist answer (sg_checklist), data-sg-item = item code
 *   data-sg-show="field=v" / "field!=v"   shown only while the selected procedure matches
 */
if (empty($hz_sg_catalogue) || !is_array($hz_sg_catalogue)) return;
$sg = $hz_sg_catalogue;
$sg_seg = function (string $store, string $field, array $opts, string $extra = '') {
    $name = 'sg_' . $store . '_' . $field;
    echo '<div class="hz-seg hz-sg-seg" role="radiogroup">';
    foreach ($opts as $code => $label) {
        echo '<label class="hz-seg-opt"><input type="radio" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars((string) $code) . '" data-sg-store="' . $store . '" data-sg-field="' . $field . '"' . $extra . '>'
           . '<b>' . htmlspecialchars((string) $label) . '</b></label>';
    }
    echo '</div>';
};
$sg_f = function (string $label, callable $inner, string $hint = '', bool $req = false) {
    echo '<div class="hz-rx-f hz-sg-f"><label>' . htmlspecialchars($label) . ($req ? ' <span class="hz-sg-req" title="Required to complete">*</span>' : '')
       . ($hint !== '' ? ' <small>' . htmlspecialchars($hint) . '</small>' : '') . '</label>';
    $inner();
    echo '<span class="hz-sg-state" aria-live="polite"></span></div>';
};
$sg_text = function (string $store, string $field, string $label, string $hint = '', int $rows = 2, bool $req = false) use ($sg_f) {
    $sg_f($label, function () use ($store, $field, $rows) {
        $id = 'sg_' . $store . '_' . $field;
        if ($rows <= 1) echo '<input type="text" class="form-control" id="' . $id . '" data-sg-store="' . $store . '" data-sg-field="' . $field . '">';
        else echo '<textarea class="form-control" rows="' . $rows . '" id="' . $id . '" data-sg-store="' . $store . '" data-sg-field="' . $field . '"></textarea>';
    }, $hint, $req);
};
$sg_input = function (string $type, string $field, string $label, string $hint = '', bool $req = false, string $attrs = '') use ($sg_f) {
    $sg_f($label, function () use ($type, $field, $attrs) {
        echo '<input type="' . $type . '" class="form-control hz-sg-short" id="sg_proc_' . $field . '" data-sg-store="proc" data-sg-field="' . $field . '"' . $attrs . '>';
    }, $hint, $req);
};
$sg_radio = function (string $field, string $label, string $list, bool $req = false, string $hint = '') use ($sg, $sg_f, $sg_seg) {
    $sg_f($label, function () use ($sg, $sg_seg, $field, $list) { $sg_seg('proc', $field, $sg[$list]); }, $hint, $req);
};
$sg_dep = function (string $when, callable $inner) {
    echo '<div class="hz-sg-dep" data-sg-show="' . htmlspecialchars($when) . '" hidden>';
    $inner();
    echo '</div>';
};
$sg_card = function (string $id, string $title, string $sub, callable $inner, string $badge = '') {
    echo '<div class="hz-rx hz-sg-card" id="' . $id . '"><div class="hz-cs-head"><div><div class="hz-cs-title">' . htmlspecialchars($title) . '</div>'
       . '<div class="hz-cs-sub">' . htmlspecialchars($sub) . '</div></div>' . $badge . '</div>';
    $inner();
    echo '</div>';
};
?>
<div id="hzSurgerySrc" hidden>

    <?php $sg_card('sgProcedures', 'Procedures of this visit', 'One record per procedure. Bill the act in Treatment › Acts, then start its record here.', function () { ?>
        <div id="sgProcList" class="hz-sg-list"></div>
        <div class="hz-sg-start" id="sgStart">
            <h3 class="hz-sg-h">Start a surgical record</h3>
            <div id="sgActs" class="hz-sg-acts"></div>
            <div class="hz-sg-typed">
                <label for="sgTypedName">Procedure not billed as an act</label>
                <div class="hz-sg-row">
                    <input type="text" class="form-control" id="sgTypedName" maxlength="255" placeholder="Name of the procedure">
                    <button type="button" class="hz-btn hz-btn-primary" id="sgTypedGo"><i class="fas fa-plus"></i> Start record</button>
                </div>
                <span class="hz-sg-state" id="sgStartState" aria-live="polite"></span>
            </div>
        </div>
    <?php }, '<span class="hz-badge hz-badge-muted" id="sgCountBadge">No procedure</span>'); ?>

    <?php $sg_card('sgHistory', 'Clinical history', 'Shared with the other services for this visit. Not a second copy.', function () use ($sg_text, $sg_f, $sg_seg) {
        $sg_text('history', 'history_present_illness', 'History of present illness', '', 3);
        $sg_f('Allergies', function () use ($sg_seg) { $sg_seg('history', 'allergy', ['1' => 'Yes', '2' => 'No', '3' => 'Unknown']); });
        echo '<div class="hz-sg-hdep" data-sg-hshow="allergy=1" hidden>';
        $sg_text('history', 'allergy_specify', 'Specify the allergy', '', 1);
        echo '</div>';
        $sg_text('history', 'current_medications', 'Current medications');
        $sg_text('history', 'immunization_vat', 'Immunization (VAT)');
        $sg_text('history', 'gyneco_obstetric_history', 'Gyneco-obstetric history');
        $sg_text('history', 'lifestyle', 'Lifestyle');
        $sg_text('history', 'psychosocial_status', 'Psychosocial status');
        $sg_text('history', 'family_history', 'Family history / current health status');
    }, '<span class="hz-badge hz-badge-muted">Shared</span>'); ?>

    <?php $sg_card('sgPreop', 'Procedure & consent', 'Before the procedure.', function () use ($sg_text, $sg_radio, $sg_dep, $sg_input) {
        echo '<div class="hz-sg-typedonly" data-sg-typed hidden>';
        $sg_text('proc', 'procedure_name', 'Procedure', 'typed, not billed', 1, true);
        echo '</div>';
        $sg_text('proc', 'indication', 'Indication', '', 2, true);
        $sg_radio('urgency', 'Urgency', 'urgency', true);
        $sg_text('proc', 'site', 'Anatomical site', '', 1, true);
        $sg_radio('laterality', 'Laterality', 'laterality', true);
        $sg_radio('asa_class', 'ASA physical status', 'asa_class');
        $sg_radio('consent', 'Consent obtained', 'yes_no', true, 'must be Yes to complete');
        $sg_dep('consent=1', function () use ($sg_radio) { $sg_radio('consent_by', 'Consent given by', 'consent_by', true); });
    }); ?>

    <?php $sg_card('sgChecklist', 'Safety checklist', 'WHO Surgical Safety Checklist, adapted to minor procedures. Every item is answered; items marked † must be Yes.', function () use ($sg) {
        foreach ($sg['checklist'] as $phase) {
            echo '<h3 class="hz-sg-h">' . htmlspecialchars($phase['phase']) . '</h3>';
            foreach ($phase['items'] as $it) {
                $code = (string) $it['code'];
                echo '<div class="hz-rx-f hz-sg-f hz-sg-check" data-sg-check="' . htmlspecialchars($code) . '"><label>' . ($it['must_yes'] ? '† ' : '') . htmlspecialchars($it['label']) . '</label>';
                echo '<div class="hz-seg hz-sg-seg" role="radiogroup">';
                foreach ($sg['checklist_response'] as $r => $label) {
                    if ((string) $r === '3' && !$it['na']) continue;
                    echo '<label class="hz-seg-opt"><input type="radio" name="sg_check_' . htmlspecialchars($code) . '" value="' . (int) $r . '" data-sg-store="check" data-sg-item="' . htmlspecialchars($code) . '"><b>' . htmlspecialchars($label) . '</b></label>';
                }
                echo '</div><span class="hz-sg-state" aria-live="polite"></span></div>';
            }
        }
    }); ?>

    <?php $sg_card('sgAnaesthesia', 'Anaesthesia', 'Health-centre anaesthesia only (decision S4).', function () use ($sg_radio, $sg_dep, $sg_text) {
        $sg_radio('anaesthesia_type', 'Anaesthesia', 'anaesthesia_type', true);
        $sg_dep('anaesthesia_type!=1', function () use ($sg_text) { $sg_text('proc', 'anaesthesia_agent', 'Agent, concentration and volume', 'e.g. lidocaine 1 %, 5 ml', 1, true); });
    }); ?>

    <?php $sg_card('sgOperative', 'Operative note', 'What was done.', function () use ($sg_text, $sg_radio, $sg_dep, $sg_input) {
        $sg_text('proc', 'performed_by', 'Performed by', '', 1, true);
        $sg_text('proc', 'assistant', 'Assistant', '', 1);
        echo '<div class="hz-sg-pair">';
        $sg_input('time', 'started_at', 'Start time', '', true);
        $sg_input('time', 'ended_at', 'End time', '', true);
        echo '</div>';
        $sg_text('proc', 'findings', 'Findings', '', 2);
        $sg_text('proc', 'procedure_note', 'Procedure description', '', 4, true);
        $sg_radio('wound_class', 'Wound class', 'wound_class', true);
        $sg_radio('closure', 'Closure', 'closure', true);
        $sg_input('number', 'blood_loss_ml', 'Estimated blood loss', 'ml', false, ' min="0" max="5000" step="1"');
        $sg_radio('specimen', 'Specimen sent', 'yes_no', true);
        $sg_dep('specimen=1', function () use ($sg_text) { $sg_text('proc', 'specimen_detail', 'Which specimen', '', 1, true); });
        $sg_radio('complication', 'Intra-operative complication', 'yes_no', true);
        $sg_dep('complication=1', function () use ($sg_text) { $sg_text('proc', 'complication_detail', 'Describe the complication', '', 2, true); });
    }); ?>

    <?php $sg_card('sgPostop', 'Post-operative care & follow-up', 'At the end of the procedure.', function () use ($sg_text, $sg_radio, $sg_dep, $sg_input) {
        $sg_radio('condition_end', 'Condition at end of procedure', 'condition_end', true);
        $sg_text('proc', 'post_op_instructions', 'Post-operative instructions', 'wound care, analgesia, warning signs', 3);
        $sg_radio('follow_up', 'Follow-up needed', 'yes_no', true);
        $sg_dep('follow_up=1', function () use ($sg_radio, $sg_input) {
            $sg_radio('follow_up_reason', 'Follow-up for', 'follow_up_reason', true);
            $sg_input('date', 'follow_up_date', 'Follow-up date', 'kept on this record; the host appointment book is not written (S6)', true);
        });
    }); ?>

    <?php $sg_card('sgFinish', 'Complete the record', 'A completed record is read-only until it is reopened with a reason.', function () { ?>
        <div id="sgFinishBody"></div>
        <div class="hz-sg-actions">
            <button type="button" class="hz-btn hz-btn-primary" id="sgCompleteGo"><i class="fas fa-check"></i> Complete record</button>
            <button type="button" class="hz-btn" id="sgRemoveGo"><i class="fas fa-trash-alt"></i> Remove draft</button>
        </div>
        <div class="hz-sg-confirm" id="sgRemoveAsk" hidden>
            Remove this draft record? It is kept in the database as removed and no longer shown.
            <button type="button" class="hz-btn hz-btn-sm" id="sgRemoveYes">Remove</button>
            <button type="button" class="hz-btn hz-btn-sm" id="sgRemoveNo">Keep</button>
        </div>
        <div class="hz-sg-reopen" id="sgReopen" hidden>
            <label for="sgReopenReason">Reason for reopening</label>
            <div class="hz-sg-row">
                <input type="text" class="form-control" id="sgReopenReason" maxlength="255">
                <button type="button" class="hz-btn" id="sgReopenGo"><i class="fas fa-unlock"></i> Reopen record</button>
            </div>
        </div>
        <span class="hz-sg-state" id="sgFinishState" aria-live="polite"></span>
    <?php }); ?>

    <?php $sg_card('sgPast', 'Surgical history', 'Earlier procedures of this patient, read only.', function () { ?>
        <div id="sgPastBody"></div>
    <?php }); ?>

</div>
