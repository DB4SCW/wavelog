<?php

class Lookup_model extends CI_Model{

	function getSatResult($queryinfo){
		$resultArray = [];
		foreach ($queryinfo['sats'] as $sat) {
			$resultArray[$sat] = '-';
		}
		$sql = "SELECT COL_SAT_NAME,
			MAX(case when COL_QSL_RCVD = 'Y' then 1 else 0 end) as qsl,
			MAX(case when COL_LOTW_QSL_RCVD = 'Y' then 1 else 0 end) as lotw,
			MAX(case when COL_EQSL_QSL_RCVD = 'Y' then 1 else 0 end) as eqsl,
			MAX(case when COL_QRZCOM_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as qrz,
			MAX(case when COL_CLUBLOG_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as clublog
			FROM ".$this->config->item('table_name')." WHERE COL_PROP_MODE = 'SAT' AND COL_CALL = ?
			GROUP BY COL_SAT_NAME";
		$query = $this->db->query($sql, [$queryinfo['callsign']]);
		foreach ($query->result() as $sat) {
			$letters = $this->confirmation_letters($sat);
			$resultArray[$sat->COL_SAT_NAME] = $letters ?: 'W';
		}
		return $resultArray;
	}

	function getSearchResult($queryinfo){
		$modes = $this->get_worked_modes($queryinfo['location_list']);

		return $this->getResultFromDatabase($queryinfo, $modes);
	}

	/**
	 * Build confirmation-letter string (Q/L/E/Z/C) for a result row, honoring
	 * the user's "Default QSL-Methods" profile setting (user_default_confirmation).
	 * Setting NULL/absent = all methods (legacy behavior); set-but-empty = worked only.
	 *
	 * @param object $row Result row with qsl/lotw/eqsl/qrz/clublog flags (0/1)
	 * @return string Concatenated letters, e.g. "QL"
	 */
	private function confirmation_letters($row) {
		$conf = $this->session->userdata('user_default_confirmation');
		$letters = '';
		foreach (['qsl' => 'Q', 'lotw' => 'L', 'eqsl' => 'E', 'qrz' => 'Z', 'clublog' => 'C'] as $flag => $letter) {
			if ($row->$flag && ($conf === null || strpos($conf, $letter) !== false)) {
				$letters .= $letter;
			}
		}
		return $letters;
	}

	function getDxccForVucc($grid) {
		$fixedgrid = (strlen($grid) > 4) ? substr($grid, 0, 4) : $grid;

		$sql = "select name from dxcc_entities
		join vuccgrids on dxcc_entities.adif = vuccgrids.adif
		where gridsquare = ?";
		$binds[] = $fixedgrid;

		$query = $this->db->query($sql, $binds);
		$dxccArray = [];

		foreach ($query->result() as $row) {
			$dxccArray[] = ucwords(strtolower($row->name), "- (/");
		}

		return $dxccArray;
	}

	/* Like getDxccForVucc, but returns adif + name rows (the flag is added by the
	 * caller via the DxccFlag library). Powers the activation-planner grid flag. */
	function getDxccForVuccGrid($grid) {
		$fixedgrid = (strlen($grid) > 4) ? substr($grid, 0, 4) : $grid;

		$sql = "select dxcc_entities.adif, dxcc_entities.name from dxcc_entities
		join vuccgrids on dxcc_entities.adif = vuccgrids.adif
		where gridsquare = ?";
		$query = $this->db->query($sql, array($fixedgrid));

		return $query->result();
	}

	function getResultFromDatabase($queryinfo, $modes) {
		// Creating an empty array with all the bands and modes from the database
		foreach ($modes as $mode) {
			foreach ($queryinfo['bands'] as $band) {
				$resultArray[$mode][$band] = '-';
			}
		}

		// Populating array with worked/confirmed band/mode combinations (Q/L/E/Z/C letters like the DXCC award table)
		foreach ($this->getQueryData($queryinfo) as $r) {
			if (in_array($r->COL_BAND, $queryinfo['bands'])) {
				$letters = $this->confirmation_letters($r);
				$resultArray[$r->COL_MODE][$r->COL_BAND] = $letters ?: 'W';
			}
		}

		if (!(isset($resultArray))) $resultArray=[];
		return $resultArray;
	}

	/*
	 * Builds information-where-part of query depending on what we are searching for
	 */
	private function build_info_query($queryinfo, &$binds) {
		$sqlquerytypestring='';
		if (strlen($queryinfo['grid']) > 4) {
			$fixedgrid = substr($queryinfo['grid'], 0, 4);
		}
		else {
			$fixedgrid = $queryinfo['grid'];
		}

		switch ($queryinfo['type']) {
		case 'dxcc':
			$sqlquerytypestring .= " and COL_DXCC = ?";
			$binds[] = $queryinfo['dxcc'];
			break;
		case 'iota':
			$sqlquerytypestring .= " and COL_IOTA = ?";
			$binds[] = $queryinfo['iota'];
			break;
		case 'vucc':
			$sqlquerytypestring .= " and (COL_GRIDSQUARE like ? or COL_VUCC_GRIDS like ?)";
			$binds[] = '%'.$fixedgrid.'%';
			$binds[] = '%'.$fixedgrid.'%';
			break;
		case 'cq':
			$sqlquerytypestring .= " and COL_CQZ = ?";
			$binds[] = $queryinfo['cqz'];
			break;
		case 'was':
			$sqlquerytypestring .= " and COL_STATE = ? and COL_DXCC in ('291', '6', '110')";
			$binds[] = $queryinfo['was'];
			break;
		case 'sota':
			$sqlquerytypestring .= " and COL_SOTA_REF = ?";
			$binds[] = $queryinfo['sota'];
			break;
		case 'pota':
			$sqlquerytypestring .= " and COL_POTA_REF = ?";
			$binds[] = $queryinfo['pota'];
			break;
		case 'wwff':
			$sqlquerytypestring .= " and COL_WWFF_REF = ?";
			$binds[] = $queryinfo['wwff'];
			break;
		case 'itu':
			$sqlquerytypestring .= " and COL_ITUZ = ?";
			$binds[] = $queryinfo['ituz'];
			break;
		case 'continent':
			$sqlquerytypestring .= " and COL_CONT = ?";
			$binds[] = $queryinfo['continent'];
			break;
		case 'dok':
			$sqlquerytypestring .= " and COL_DARC_DOK = ?";
			$binds[] = $queryinfo['dok'];
			break;
		default: break;
		}
		return $sqlquerytypestring;
	}

	/*
	 * Builds query depending on what we are searching for.
	 * One row per band/mode, MAX-flags per confirmation type (same logic as the DXCC award table).
	 */
	function getQueryData($queryinfo) {
		$binds = [];

		$sql = "SELECT CASE WHEN COL_PROP_MODE = 'SAT' THEN 'SAT' ELSE COL_BAND END as COL_BAND,
			LOWER(COALESCE(NULLIF(COL_SUBMODE, ''), COL_MODE)) as COL_MODE,
			MAX(case when COL_QSL_RCVD = 'Y' then 1 else 0 end) as qsl,
			MAX(case when COL_LOTW_QSL_RCVD = 'Y' then 1 else 0 end) as lotw,
			MAX(case when COL_EQSL_QSL_RCVD = 'Y' then 1 else 0 end) as eqsl,
			MAX(case when COL_QRZCOM_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as qrz,
			MAX(case when COL_CLUBLOG_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as clublog
			FROM " . $this->config->item('table_name') . " thcv
			where station_id in (" . $queryinfo['location_list'] . ")";

		$sql .= $this->build_info_query($queryinfo,$binds);

		$sql .= " GROUP BY 1, 2";

		$query = $this->db->query($sql,$binds);

		return $query->result();
	}

	/*
	 * Get's the worked modes from the log
	 */
	function get_worked_modes($location_list)
	{
		// get all worked modes from database
		$data = $this->db->query(
			"SELECT distinct LOWER(`COL_MODE`) as `COL_MODE` FROM `" . $this->config->item('table_name') . "` WHERE station_id in (" . $location_list . ") order by COL_MODE ASC"
		);
		$results = array();
		foreach ($data->result() as $row) {
			array_push($results, $row->COL_MODE);
		}

		$data = $this->db->query(
			"SELECT distinct LOWER(`COL_SUBMODE`) as `COL_SUBMODE` FROM `" . $this->config->item('table_name') . "` WHERE station_id in (" . $location_list . ") and coalesce(COL_SUBMODE, '') <> '' order by COL_SUBMODE ASC"
		);
		foreach ($data->result() as $row) {
			if (!in_array($row, $results)) {
				array_push($results, $row->COL_SUBMODE);
			}
		}

		return $results;
	}
}
