<center> ITBN <br>
    Yes
    <input type="radio" name="fever_history" id="pcm35"
        onclick="updateFeverHistorySelection(35, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /> &nbsp;&nbsp;&nbsp;
    No
    <input type="radio" name="fever_history" id="pcm36"
        onclick="updateFeverHistorySelection(36, '<?= $date_opd ?>', '<?= $code ?>', '<?= $service ?>')" /><br>
    <input type="date" class="form-control" id="date" name="date" required>
</center>