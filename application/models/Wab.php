<?php

class Wab extends CI_Model {

	function __construct() {
		$this->load->library('Genfunctions');
	}

	function get_wab_array($location_list, $postdata) { // $mode, $qsl, $lotw, $eqsl, $qrz, $clublog, $sat, $orbit) {
		$worked = array();
		$confirmed = array();

		$worked = $this->getWabWorked($location_list, $postdata);

		$confirmed = $this->getWabConfirmed($location_list, $postdata);

		$wabarray = array();

		$workedGridArray = array();
		foreach ($worked as $w) {
			array_push($workedGridArray, $w->COL_SIG_INFO);
			$wabarray += array(
				$w->COL_SIG_INFO => 'W'
			);
		}

		$confirmedGridArray = array();
		foreach ($confirmed as $c) {
			array_push($confirmedGridArray, $c->COL_SIG_INFO);

			if(array_key_exists($c->COL_SIG_INFO, $wabarray)){
				$wabarray[$c->COL_SIG_INFO] = 'C';
			} else {
				$wabarray += array(
					$c->COL_SIG_INFO => 'C'
				);
			}
		}

		return $wabarray;
	}

	/*
	 * Function returns all worked, but not confirmed states
	 * $postdata contains data from the form, in this case Lotw or QSL are used
	 */
	function getWabWorked($location_list, $postdata) { // $mode, $sat, $orbit) {
		$bindings=[];
		$sql = "SELECT distinct COL_SIG_INFO FROM " . $this->config->item('table_name') . " thcv
			where station_id in (" . $location_list . ") and COL_SIG = 'WAB' and coalesce(COL_SIG_INFO, '') <> ''";

		$sql .= $this->genfunctions->addBandToQuery($postdata['band'],$bindings);

		if ($postdata['band'] == 'SAT') {
			if ($postdata['sat'] != 'All') {
				$sql .= " and COL_SAT_NAME = ?";
				$bindings[]=$postdata['sat'];
			}
		}

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->addOrbitToQuery($postdata['orbit'],$bindings);

		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	/*
	 * Function returns all confirmed states on given band and on LoTW or QSL
	 * $postdata contains data from the form, in this case Lotw or QSL are used
	 */
	function getWabConfirmed($location_list, $postdata) { // $mode, $qsl, $lotw, $eqsl, $qrz, $clublog, $sat, $orbit) {
		$bindings=[];
		$sql = "SELECT distinct COL_SIG_INFO FROM " . $this->config->item('table_name') . " thcv
			where station_id in (" . $location_list . ") and COL_SIG = 'WAB' and coalesce(COL_SIG_INFO, '') <> ''";

		$sql .= $this->genfunctions->addBandToQuery($postdata['band'],$bindings);

		if ($postdata['band'] == 'SAT') {
			if ($postdata['sat'] != 'All') {
				$sql .= " and COL_SAT_NAME = ?";
				$bindings[]=$postdata['sat'];
			}
		}

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->addOrbitToQuery($postdata['orbit'],$bindings);

		$sql .= $this->genfunctions->addQslToQuery($postdata);

		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	/*
	 * Function returns one row per WAB QSO, for the WAB list. Same filters
	 * as getWabWorked() but no confirmation filter: each row carries its own
	 * per-QSL-system confirmation state.
	 */
	function get_wab_qsos($location_list, $postdata) {
		$bindings=[];
		$sql = "select COL_PRIMARY_KEY, COL_SIG_INFO, COL_CALL, COL_TIME_ON, COL_BAND, COL_MODE, COL_SUBMODE, COL_GRIDSQUARE, COL_SAT_NAME,
				COL_QSL_RCVD, COL_LOTW_QSL_RCVD, COL_EQSL_QSL_RCVD,
				COL_QRZCOM_QSO_DOWNLOAD_STATUS as qrz,
				COL_CLUBLOG_QSO_DOWNLOAD_STATUS as clublog
			from " . $this->config->item('table_name') . " thcv
			where station_id in (" . $location_list . ") and COL_SIG = 'WAB' and coalesce(COL_SIG_INFO, '') <> ''";

		$sql .= $this->genfunctions->addBandToQuery($postdata['band'],$bindings);

		if ($postdata['band'] == 'SAT') {
			if ($postdata['sat'] != 'All') {
				$sql .= " and COL_SAT_NAME = ?";
				$bindings[]=$postdata['sat'];
			}
		}

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->addOrbitToQuery($postdata['orbit'],$bindings);

		$sql .= " order by COL_SIG_INFO, COL_TIME_ON";

		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	// Adds orbit type to query
	function addOrbitToQuery($orbit,&$binding) {
		$sql = '';
		if ($orbit != 'All') {
			$sql .= ' AND satellite.orbit = ?';
			$binding[]=$orbit;
		}

		return $sql;
	}

	/*
	 * WAB tool: shared WHERE for the candidate queries — gridsquare >= 6
	 * chars and no foreign SIG (empty, or WAB with empty square). $search
	 * filters callsign/grid; $full_grids (array) restricts to the given
	 * normalized grids (empty array matches nothing).
	 */
	private function wab_candidates_sql($station_id, $dxcc_ids, $search, &$bindings, $full_grids = null) {
		$sql = "from " . $this->config->item('table_name') . " thcv
			join station_profile on thcv.station_id = station_profile.station_id
			where station_profile.user_id = ?
			and length(COL_GRIDSQUARE) >= 6
			and (coalesce(COL_SIG, '') = '' or (COL_SIG = 'WAB' and coalesce(COL_SIG_INFO, '') = ''))";
		$bindings[]=$this->session->userdata('user_id');

		if ($station_id && is_numeric($station_id)) {
			$sql .= " and thcv.station_id = ?";
			$bindings[]=$station_id;
		}

		if (is_array($dxcc_ids) && count($dxcc_ids) > 0) {
			$sql .= " and COL_DXCC in (" . implode(',', array_fill(0, count($dxcc_ids), '?')) . ")";
			$bindings = array_merge($bindings, array_map('intval', $dxcc_ids));
		}

		if ($search !== '') {
			$sql .= " and (COL_CALL like ? or COL_GRIDSQUARE like ?)";
			$bindings[] = '%' . $search . '%';
			$bindings[] = '%' . $search . '%';
		}

		// normalized the same way as get_wab_candidate_grids(), so the
		// grid list resolved in PHP matches the rows this query returns
		if (is_array($full_grids)) {
			if (count($full_grids) === 0) {
				$sql .= " and 1=0";
			} else {
				$sql .= " and upper(left(trim(COL_GRIDSQUARE), 8)) in (" . implode(',', array_fill(0, count($full_grids), '?')) . ")";
				$bindings = array_merge($bindings, $full_grids);
			}
		}

		return $sql;
	}

	/*
	 * WAB tool: candidate rows for the paginated scan table. $order_col is a
	 * DataTables column index (see $sortable below); null $limit = everything
	 * (bulk apply).
	 */
	function get_wab_candidates($station_id = null, $dxcc_ids = null, $search = '', $order_col = 1, $order_dir = 'desc', $limit = null, $offset = 0, $full_grids = null) {
		$bindings=[];
		$sql = "select COL_PRIMARY_KEY, COL_CALL, COL_TIME_ON, COL_BAND, COL_GRIDSQUARE, COL_SAT_NAME, station_profile.station_profile_name,
			COL_QSL_RCVD, COL_LOTW_QSL_RCVD, COL_EQSL_QSL_RCVD,
			COL_QRZCOM_QSO_DOWNLOAD_STATUS as qrz,
			COL_CLUBLOG_QSO_DOWNLOAD_STATUS as clublog
			" . $this->wab_candidates_sql($station_id, $dxcc_ids, $search, $bindings, $full_grids);

		$sortable = array(1 => 'COL_TIME_ON', 2 => 'COL_CALL', 3 => 'COL_BAND', 4 => 'COL_GRIDSQUARE', 6 => 'station_profile.station_profile_name');
		$order_by = $sortable[(int)$order_col] ?? 'COL_TIME_ON';
		$order_dir = strtolower((string)$order_dir) === 'asc' ? 'asc' : 'desc';
		// col_primary_key tiebreaker keeps the order stable across pages
		$sql .= " order by " . $order_by . " " . $order_dir . ", COL_PRIMARY_KEY " . $order_dir;

		if ($limit !== null) {
			// limit/offset are int-cast inline: CI3 query bindings are escaped
			// as values, so they cannot be bound as placeholders
			$sql .= " limit " . (int)$limit . " offset " . (int)$offset;
		}

		$query = $this->db->query($sql,$bindings);

		return $query;
	}

	/*
	 * WAB tool: distinct normalized gridsquares among the candidates, so the
	 * scan summary can be computed per grid instead of per QSO row
	 */
	function get_wab_candidate_grids($station_id = null, $dxcc_ids = null) {
		$bindings=[];
		$sql = "select distinct upper(left(trim(COL_GRIDSQUARE), 8)) as grid
			" . $this->wab_candidates_sql($station_id, $dxcc_ids, '', $bindings) . "
			order by grid";

		$query = $this->db->query($sql,$bindings);

		$grids = array();
		foreach ($query->result() as $row) {
			$grids[] = $row->grid;
		}
		return $grids;
	}

	/*
	 * WAB tool: re-fetch candidates by primary key. Ownership, empty-SIG
	 * policy and the DXCC check are re-applied, so apply() never trusts the
	 * client-submitted id list.
	 */
	function get_wab_candidates_by_ids($ids, $user_station_ids, $dxcc_ids) {
		$bindings=[];
		$sql = "select COL_PRIMARY_KEY, COL_GRIDSQUARE
			from " . $this->config->item('table_name') . " thcv
			where thcv.station_id in (" . implode(',', array_fill(0, count($user_station_ids), '?')) . ")
			and COL_PRIMARY_KEY in (" . implode(',', array_fill(0, count($ids), '?')) . ")
			and length(COL_GRIDSQUARE) >= 6
			and COL_DXCC in (" . implode(',', array_fill(0, count($dxcc_ids), '?')) . ")
			and (coalesce(COL_SIG, '') = '' or (COL_SIG = 'WAB' and coalesce(COL_SIG_INFO, '') = ''))";
		$bindings = array_merge(array_map('intval', $user_station_ids), array_map('intval', $ids), array_map('intval', $dxcc_ids));

		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	/*
	 * WAB tool: write the WAB square into the given QSOs. The empty-SIG
	 * policy is re-checked at write time, so QSOs that gained another SIG
	 * between scan and apply are never touched.
	 */
	function apply_wab_square($square, $ids, $user_station_ids) {
		$bindings = array_merge(
			array('WAB', strtoupper($square)),
			array_map('intval', $ids),
			array_map('intval', $user_station_ids)
		);

		$sql = "update " . $this->config->item('table_name') . " thcv
			set COL_SIG = ?, COL_SIG_INFO = ?
			where COL_PRIMARY_KEY in (" . implode(',', array_fill(0, count($ids), '?')) . ")
			and station_id in (" . implode(',', array_fill(0, count($user_station_ids), '?')) . ")
			and (coalesce(COL_SIG, '') = '' or (COL_SIG = 'WAB' and coalesce(COL_SIG_INFO, '') = ''))";

		$this->db->query($sql, $bindings);

		return $this->db->affected_rows();
	}

}
