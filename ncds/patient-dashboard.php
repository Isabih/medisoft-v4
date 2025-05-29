<div class="col-md-4">
    <?php include './gauge-chart.php' ?>
</div>
<!-- <div class="col-md-8">
    <?php include './line-chart-pressure.php' ?>
</div> -->
<div class="col-md-8">
    <?php include './line-chart-bg.php' ?>
</div>
<div class="col-md-12">
    <table style="width:99%" border="1" class="table table-bordered table-sm">
        <tr>
            <th colspan="18" style="text-align:center;">NCDS</th>
        </tr>
        <tr style="font-size: small;">
            <td>Mois 0 <br> Month 0 </td>
            <td>Mois 1 <br> Month 1 </td>
            <td>Mois 2 <br> Month 2 </td>
            <td>Mois 3 <br> Month 3 </td>
            <td>Mois 4 <br> Month 4 </td>
            <td>Mois 5 <br> Month 5 </td>
            <td colspan="2" style="background: #EFEFEF;">Mois 6 <br> Month 6 </td>
            <td>Mois 7 <br> Month 7 </td>
            <td>Mois 8 <br> Month 8 </td>
            <td>Mois 9 <br> Month 9 </td>
            <td>Mois 10 <br> Month 10 </td>
            <td>Mois 11 <br> Month 11 </td>
            <td colspan="4" style="text-align: center; background: #EFEFEF;">Mois 12 <br> Month 12
            </td>
        </tr>
        <tr style="font-size: small;">
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA/TTT</td>
            <td>Proteinurie</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA <br> /TTT</td>
            <td>TA/TTT</td>
            <td>Creatinine</td>
            <td>Proteinurie</td>
            <td>Fond d'Oeil</td>
        </tr>
        <tr style="font-size: medium;">
            <td><?= $vitals['Pressure'] ?? 'N/A'; ?></td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td rowspan="2"></td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td rowspan="2">&nbsp;</td>
            <td rowspan="2">&nbsp;</td>
            <td rowspan="2"></td>
        </tr>
        <tr style="font-size: medium;">
            <td><?= '1A' ?? 'N/A'; ?> </td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
            <td>&nbsp;</td>
        </tr>

    </table>
</div>