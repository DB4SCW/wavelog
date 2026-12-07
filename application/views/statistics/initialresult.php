<?php
if ($intials_array) {
    // Get Date format
    if($this->session->userdata('user_date_format')) {
        // If Logged in and session exists
        $custom_date_format = $this->session->userdata('user_date_format');
    } else {
        // Get Default date format from /config/wavelog.php
        $custom_date_format = $this->config->item('qso_date_format');
    }
    echo '<table style="width:100%" class="table table-sm intialstable table-bordered table-hover table-striped table-condensed text-center">
			<thead>
                    <tr>
                        <th>#</th>
                        <th>' . __("Date") . '</th>
                        <th>' . __("Time") . '</th>
                        <th>' . __("Callsign") . '</th>
						<th>' . __("Band") . '</th>
						<th>' . __("Mode") . '</th>
						<th>' . __("Gridsquare") . '</th>
						<th>' . __("State") . '</th>
						<th style="text-align: right !important">' . __("Distance") . '</th>
                    </tr>
                </thead>
                <tbody>';
		$i = 1;
	foreach ($intials_array as $line) {
        $date_as_timestamp = strtotime($line->COL_TIME_ON ?? '1970-01-01 00:00:00');
        echo '<tr>
                <td>' . $i++ . '</td>
                <td>' . date($custom_date_format, $date_as_timestamp) . '</td>
                <td>' . date('H:i', $date_as_timestamp) . '</td>
                <td class="callsign"><a href=javascript:displayQso(' . $line->COL_PRIMARY_KEY . ')>' . $line->COL_CALL . '</a></td>
                <td>' . $line->COL_BAND . '</td>
                <td>' . (empty($line->COL_SUBMODE) ? ($line->COL_MODE ?? '') : $line->COL_SUBMODE) . '</td>
				<td>' . (empty($line->COL_VUCC_GRIDS) ? ($line->COL_GRIDSQUARE ?? '') : $line->COL_VUCC_GRIDS) . '</td>
				<td>' . $line->COL_STATE . '</td>
                <td style="text-align: right">'.sprintf("%.01f", (floatval($line->COL_DISTANCE) * $factor)); echo ' '.$unit.'</td>
		</tr>';
	}

		echo '</tbody></table>';
} else {
	echo __("No EME QSOs were found.");
}
