<?php
/**
 * Eye-care markup for the care modal (service 3). Hidden until care/js/eye-modal.js
 * moves each block into the shared step. Nothing here is pre-selected.
 * Needs $hz_eye_catalogue from opd-adult.php.
 * (17 Nov 2026: the symptom loop used the name $code, which is the PATIENT number on opd-adult.php - after it ran, the page
 *  saved eye data for patient 24 (the last symptom code) instead of the real patient. Renamed to $eye_sym_code.)
 */
if (empty($hz_eye_catalogue) || !is_array($hz_eye_catalogue)) return;

$eye_yes = $hz_eye_catalogue['yes_no'];
$eye_seg = function (string $name, array $opts): void {
    echo '<div class="hz-seg hz-eye-seg" role="radiogroup">';
    foreach ($opts as $o) {
        echo '<label class="hz-seg-opt"><input type="radio" name="' . htmlspecialchars($name) . '" value="' . (int) $o['code'] . '">'
           . '<b>' . htmlspecialchars($o['label']) . '</b></label>';
    }
    echo '</div>';
};
?>
<div id="hzEyeSrc" hidden>
    <section class="hz-rx hz-eye-card" id="eyeComplaints">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Presenting eye complaint</div>
            <div class="hz-cs-sub">Tick a symptom, then say which eye. Only ticked symptoms are saved. Group headings are not.</div>
        </div></div>
        <?php foreach ($hz_eye_catalogue['symptom_groups'] as $g): ?>
        <fieldset class="hz-eye-group">
            <legend><?= htmlspecialchars($g['label']) ?></legend>
            <?php foreach ($g['symptoms'] as $s):
                $eye_sym_code = (int) $s['code'];
                $other = !empty($s['needs_text']);
            ?>
            <div class="hz-eye-row" data-eye-row="<?= $eye_sym_code ?>">
                <label class="hz-eye-tick">
                    <input type="checkbox" data-eye-symptom="<?= $eye_sym_code ?>">
                    <span class="hz-eye-name"><?= htmlspecialchars($s['label']) ?></span>
                </label>
                <div class="hz-eye-aff" role="radiogroup" aria-label="Affected eye for <?= htmlspecialchars($s['label']) ?>">
                    <?php foreach ($hz_eye_catalogue['eyes'] as $e): ?>
                    <label class="hz-eye-eye"><input type="radio" name="eye_aff_<?= $eye_sym_code ?>" value="<?= (int) $e['code'] ?>" data-short="<?= htmlspecialchars($e['short']) ?>">
                        <span><?= htmlspecialchars($e['short']) ?></span> <small><?= htmlspecialchars($e['label']) ?></small></label>
                    <?php endforeach; ?>
                </div>
                <?php if ($other): ?>
                <label class="hz-eye-other" for="eyeOtherText">Describe the other symptoms
                    <textarea id="eyeOtherText" class="form-control" rows="2" maxlength="4000"></textarea>
                </label>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </fieldset>
        <?php endforeach; ?>
        <span class="hz-eye-state" id="eyeComplaintState" aria-live="polite"></span>
    </section>

    <section class="hz-rx hz-eye-card" id="eyeAssess">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Eye assessment</div>
            <div class="hz-cs-sub">WHO primary eye care screen. An unanswered item stays not assessed. Nothing is marked normal in advance.</div>
        </div></div>
        <p class="hz-eye-hint" id="eyeScreenHint">Dépistage Œil (Yes, No, Pas fait) is the host screening answer. Saving this assessment does not change it.</p>
        <div id="eyeScreenSlot"></div>
        <?php foreach ($hz_eye_catalogue['assessment_items'] as $it):
            $no = (int) $it['no'];
            $opts = ($it['kind'] ?? '') === 'yes_no' ? $eye_yes : ($it['options'] ?? []);
            $both = !empty($it['both_eyes']);
        ?>
        <div class="hz-eye-item" data-eye-item="<?= $no ?>">
            <p class="hz-eye-q"><?= $no ?>. <?= htmlspecialchars($it['label']) ?></p>
            <p class="hz-eye-na">Not assessed</p>
            <?php if ($both): ?>
            <div class="hz-eye-both">
                <span class="hz-eye-side">Both eyes</span>
                <?php $eye_seg('eye_both_' . $no, $opts); ?>
                <p class="hz-eye-note">Asked once. The same answer is stored for the right eye and the left eye.</p>
            </div>
            <?php else: ?>
            <div class="hz-eye-sides">
                <div><span class="hz-eye-side">Right eye</span><?php $eye_seg('eye_re_' . $no, $opts); ?></div>
                <div><span class="hz-eye-side">Left eye</span><?php $eye_seg('eye_le_' . $no, $opts); ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <span class="hz-eye-state" id="eyeAssessState" aria-live="polite"></span>
    </section>

    <section class="hz-rx hz-eye-card" id="eyeContext">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Consultation context</div>
            <div class="hz-cs-sub">A campaign visit is still this queue visit. Regular consultation is the default until you choose otherwise.</div>
        </div></div>
        <div class="hz-seg hz-eye-seg" id="eyeContextSeg" role="radiogroup" aria-label="Consultation context">
            <?php foreach ($hz_eye_catalogue['contexts'] as $c): ?>
            <label class="hz-seg-opt"><input type="radio" name="eye_context" value="<?= (int) $c['code'] ?>"><b><?= htmlspecialchars($c['label']) ?></b></label>
            <?php endforeach; ?>
        </div>
        <p class="hz-eye-hint" id="eyeContextHint"></p>
        <span class="hz-eye-state" id="eyeContextState" aria-live="polite"></span>
    </section>

    <section class="hz-rx hz-eye-card" id="eyeAction">
        <div class="hz-rx-f hz-eye-f">
            <label for="eyeActionText">Treatment / action taken</label>
            <textarea id="eyeActionText" class="form-control" rows="2" maxlength="4000"></textarea>
            <span class="hz-eye-state" id="eyeActionState" aria-live="polite"></span>
        </div>
    </section>

    <section class="hz-rx hz-eye-card" id="eyeTreat">
        <div class="hz-cs-head"><div>
            <div class="hz-cs-title">Patient prescribed to</div>
            <div class="hz-cs-sub">Medicines and consumables stay in the lists above. A prescription still needs a principal diagnosis.</div>
        </div></div>
        <div class="hz-seg hz-eye-seg hz-eye-tx" id="eyeTxSeg" role="group" aria-label="Patient prescribed to">
            <?php foreach ($hz_eye_catalogue['treatment_types'] as $t): ?>
            <button type="button" class="hz-seg-opt" data-eye-tx="<?= (int) $t['code'] ?>" aria-pressed="false"><b><?= htmlspecialchars($t['label']) ?></b></button>
            <?php endforeach; ?>
        </div>
        <span class="hz-eye-state" id="eyeTxState" aria-live="polite"></span>
        <div class="hz-rx-f hz-eye-f">
            <label for="eyeEduText">Education</label>
            <textarea id="eyeEduText" class="form-control" rows="2" maxlength="4000"></textarea>
            <span class="hz-eye-state" id="eyeEduState" aria-live="polite"></span>
        </div>
    </section>
</div>
