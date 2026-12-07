<?php
	// Get Date format
	if($this->session->userdata('user_date_format')) {
		// If Logged in and session exists
		$custom_date_format = $this->session->userdata('user_date_format');
	} else {
		// Get Default date format from /config/wavelog.php
		$custom_date_format = $this->config->item('qso_date_format');
	}
?>

<div class="container-fluid">
    <?php if (!empty($qsos) && count($qsos) > 0): ?>
		<div class="table-responsive" style="max-height:50vh; overflow:auto;">
		<p class="text-muted">
				<?php echo sprintf(__("Found %s QSO(s) missing state information for DXCC %s."), count($qsos), $country);?>
		</p>
            <table class="table table-sm table-striped table-hover">
                <thead>
                    <tr>
                        <th><?= __("Call") ?></th>
                        <th><?= __("Date/Time") ?></th>
                        <th><?= __("Mode") ?></th>
                        <th><?= __("Band") ?></th>
                        <th><?= __("State") ?></th>
                        <th><?= __("Gridsquare") ?></th>
                        <th><?= __("DXCC") ?></th>
                        <th><?= __("Station") ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($qsos as $qso): ?>
                        <tr>
                            <td><?php echo '<a id="edit_qso" href="javascript:displayQso(' . (int) $qso->COL_PRIMARY_KEY . ')">' . htmlspecialchars($qso->COL_CALL) . '</a>'; ?></td>
							<td><?php $timestamp = strtotime($qso->COL_TIME_ON); echo date($custom_date_format . ' H:i', $timestamp); ?></td>
                            <td><?php echo html_escape($qso->COL_MODE); ?></td>
                            <td><?php echo html_escape($qso->COL_BAND); ?></td>
							<td><?php echo html_escape($qso->COL_STATE); ?></td>
                            <td><?php echo html_escape($qso->COL_GRIDSQUARE); ?></td>
							<td><?php echo htmlspecialchars(ucwords(strtolower($qso->dxcc_name), "- (/"), ENT_QUOTES, 'UTF-8'); ?></td>
							<td><?php echo html_escape($qso->station_profile_name); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
	</div>
    <?php else: ?>
        <div class="alert alert-success">
            <h4><?= __("No Issues Found") ?></h4>
        </div>
    <?php endif; ?>
</div>
