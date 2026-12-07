<?php

class Dxatlas_model extends CI_Model
{

	/*
	 *  Fetches worked and confirmed gridsquare from the logbook
	 */
	function get_gridsquares($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate) {
		$gridArray = $this->fetchGrids($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate);

		if (isset($gridArray)) {
			return $gridArray;
		} else {
			return 0;
		}
	}

	/*
	 * Builds the array for worked and confirmed gridsquares
	 */
	function fetchGrids($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate) {

		// Getting all the worked grids
		$col_gridsquare_worked = $this->get_grids($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate, 'none', 'single');

		$workedGridArray = array();
		foreach ($col_gridsquare_worked as $workedgrid) {
			array_push($workedGridArray, $workedgrid['gridsquare']);
		}

		$col_vucc_grids_worked = $this->get_grids($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate, 'none', 'multi');

		foreach ($col_vucc_grids_worked as $gridSplit) {
			$grids = explode(",", $gridSplit['COL_VUCC_GRIDS']);
			foreach($grids as $key) {
				$grid_four = strtoupper(substr(trim($key),0,4));

				if(!in_array($grid_four, $workedGridArray)){
					array_push($workedGridArray, $grid_four);
				}
			}
		}

		// Getting all the confirmed grids
		$col_gridsquare_confirmed = $this->get_grids($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate, 'both', 'single');

		$confirmedGridArray = array();
		foreach ($col_gridsquare_confirmed as $confirmedgrid) {
			array_push($confirmedGridArray, $confirmedgrid['gridsquare']);
			if(in_array($confirmedgrid['gridsquare'], $workedGridArray)){
				$index = array_search($confirmedgrid['gridsquare'],$workedGridArray);
				unset($workedGridArray[$index]);
			}
		}

		$col_vucc_grids_confirmed = $this->get_grids($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate, 'both', 'multi');

		foreach ($col_vucc_grids_confirmed as $gridSplit) {
			$grids = explode(",", $gridSplit['COL_VUCC_GRIDS']);
			foreach($grids as $key) {
				$grid_four = strtoupper(substr(trim($key),0,4));

				if(!in_array($grid_four, $confirmedGridArray)){
					array_push($confirmedGridArray, $grid_four);
				}
				if(in_array($grid_four, $workedGridArray)){
					$index = array_search($grid_four,$workedGridArray);
					unset($workedGridArray[$index]);
				}
			}
		}

		$vuccArray['worked'] = $workedGridArray;
		$vuccArray['confirmed'] = $confirmedGridArray;

		return $vuccArray;
	}

	/*
	 * Gets the grids from the datbase
	 *
	 * Filters:
	 *
	 * $band = filter on band
	 * $mode = filter on mode
	 * $dxcc = filter on dxx
	 * $cqz = filter on cq zone
	 * $propagation = Filter on propagation
	 * $fromdate = Date range from
	 * $todate = Date range to
	 * $column = Chooses if we fetch from col_gridsquare (only single grids) or col_vucc_grids (multisquares)
	 * $confirmationMethod - qsl, lotw or both, use anything else to skip confirmed
	 *
	 */
	function get_grids($station_id, $band, $mode, $dxcc, $cqz, $propagation, $fromdate, $todate, $confirmationMethod, $column) {
		$bindings = [];

		if ($column == 'single') {
			$sql = "select distinct upper(substring(COL_GRIDSQUARE, 1, 4)) gridsquare
					from " . $this->config->item('table_name') .
					' join station_profile on station_profile.station_id = ' . $this->config->item('table_name').'.station_id' .
				" where COL_GRIDSQUARE <> ''";
		} else if ($column == 'multi') {
			$sql = "select COL_VUCC_GRIDS
            	 from " . $this->config->item('table_name') .
				 ' join station_profile on station_profile.station_id = ' . $this->config->item('table_name').'.station_id' .
				" where COL_VUCC_GRIDS <> '' ";
		} else {
			return [];
		}

		if ($station_id != "All") {
			$sql .= ' and ' . $this->config->item('table_name'). '.station_id = ?';
			$bindings[] = $station_id;
		}

		if ($confirmationMethod == 'both') {
			$sql .= " and (COL_QSL_RCVD='Y' or COL_LOTW_QSL_RCVD='Y')";
		}
		else if ($confirmationMethod == 'qsl') {
			$sql .= " and COL_QSL_RCVD='Y'";
		}
		else if ($confirmationMethod == 'lotw') {
			$sql .= " and COL_LOTW_QSL_RCVD='Y'";
		}

		if ($band != 'All') {
			if ($band == 'SAT') {
				$sql .= " and COL_PROP_MODE = ?";
				$bindings[] = $band;
			} else {
				$sql .= " and COL_PROP_MODE != ?";
				$bindings[] = 'SAT';
				$sql .= " and COL_BAND = ?";
				$bindings[] = $band;
			}
		}

		if ($mode != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[] = $mode;
			$bindings[] = $mode;
		}

		if ($dxcc != 'All') {
			$sql .= " and COL_DXCC = ?";
			$bindings[] = $dxcc;
		}

		if ($cqz != 'All') {
			$sql .= " and COL_CQZ = ?";
			$bindings[] = $cqz;
		}

		if ($propagation != 'All') {
			$sql .= " and COL_PROP_MODE = ?";
			$bindings[] = $propagation;
		}

		// If date is set, we format the date and add it to the where-statement
		if ($fromdate != "") {
			$sql .= " and COL_TIME_ON >= ?";
			$bindings[] = $fromdate . ' 00:00:00';
		}
		if ($todate != "") {
			$sql .= " and COL_TIME_ON <= ?";
			$bindings[] = $todate . ' 23:59:59';
		}

		$sql .= ' and station_profile.user_id = ?';
		$bindings[] = $this->session->userdata('user_id');

		$query = $this->db->query($sql, $bindings);

		return $query->result_array();
	}
}
?>
