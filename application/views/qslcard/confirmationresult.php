<?php
if ($this->session->userdata('user_date_format')) {
	// If Logged in and session exists
	$custom_date_format = $this->session->userdata('user_date_format');
} else {
	// Get Default date format from /config/wavelog.php
	$custom_date_format = $this->config->item('qso_date_format');
}

if ($result) { ?>
	<div class="table-responsive">
		<table style="width:100%" class="confirmationtable table table-sm table-striped text-center">
			<thead>
				<tr>
					<th><?= __("Callsign"); ?></th>
					<th><?= __("QSO date"); ?></th>
					<th><?= __("Mode"); ?></th>
					<th><?= __("Band"); ?></th>
					<th><?= __("Gridsquare"); ?></th>
					<th><?= __("Confirmation date"); ?></th>
					<th><?= __("Type"); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($result as $qso) {
					$qsotimestamp = strtotime($qso->COL_TIME_ON);
					$confirmationtimestamp = strtotime($qso->rxdate);
					?>
					<tr>
						<td style="text-align: center; vertical-align: middle;" ><a class="callsign" href="javascript:displayQso(<?php echo (int) $qso->COL_PRIMARY_KEY; ?>)"><?php echo html_escape($qso->COL_CALL); ?></a></td>
						<td style="text-align: center; vertical-align: middle;" ><?php echo date($custom_date_format, $qsotimestamp) . ' ' . date('H:i', $qsotimestamp)?></td>
						<td style="text-align: center; vertical-align: middle;" ><?php echo html_escape($qso->COL_SUBMODE == null ? $qso->COL_MODE : $qso->COL_SUBMODE);?></td>
						<td style="text-align: center; vertical-align: middle;" ><?php if($qso->COL_SAT_NAME != null) { echo html_escape($qso->COL_SAT_NAME); } else { echo html_escape(strtolower($qso->COL_BAND)); };?></td>
						<td style="text-align: center; vertical-align: middle;" ><?php if($qso->COL_VUCC_GRIDS != null) { echo html_escape($qso->COL_VUCC_GRIDS); } else { echo html_escape($qso->COL_GRIDSQUARE); } ;?></td>
						<td style="text-align: center; vertical-align: middle;" ><?php echo date($custom_date_format, $confirmationtimestamp)." ".date('H:i', $confirmationtimestamp);
						if ($qso->qslcount ?? 0 != 0) {
							echo ' <a href="javascript:displayQsl('.$qso->COL_PRIMARY_KEY.');"><i class="fa fa-id-card"></i></a>';
						}
						if ($qso->type == 'eQSL') {
							echo ' <a href="'.site_url('eqsl/image/'.$qso->COL_PRIMARY_KEY).'" data-fancybox="images" data-width="528" data-height="336"><i class="fa fa-id-card"></i></a>';
						}
						?></td>
						<td style="text-align: center; vertical-align: middle;" ><?php echo $qso->type;?></td>
					</tr>

				<?php } ?>
			</tbody>
			<table>
	</div>
<?php } else {
	echo __("No confirmations found.");
} ?>
