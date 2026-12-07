<?php

class WAPC extends CI_Model {

	private $location_list=null;
	function __construct() {
		$this->load->library('Genfunctions');
		$this->load->model('logbooks_model');
		$logbooks_locations_array = $this->logbooks_model->list_logbook_relationships($this->session->userdata('active_station_logbook'));
		$this->location_list = "'".implode("','",$logbooks_locations_array)."'";
	}

	// Province Code => Name
	public $cnProvinces = array(
		'BJ' => 'Beijing',
		'HL' => 'Heilongjiang',
		'LN' => 'Liaoning',
		'JL' => 'Jilin',
		'HE' => 'Hebei',
		'TJ' => 'Tianjin',
		'NM' => 'Nei Mongol',
		'SX' => 'Shanxi',
		'SH' => 'Shanghai',
		'SD' => 'Shandong',
		'JS' => 'Jiangsu',
		'ZJ' => 'Zhejiang',
		'JX' => 'Jiangxi',
		'FJ' => 'Fujian',
		'AH' => 'Anhui',
		'HA' => 'Henan',
		'HB' => 'Hubei',
		'HN' => 'Hunan',
		'GD' => 'Guangdong',
		'GX' => 'Guangxi',
		'HI' => 'Hainan',
		'SC' => 'Sichuan',
		'CQ' => 'Chongqing',
		'GZ' => 'Guizhou',
		'YN' => 'Yunnan',
		'SN' => 'Shaanxi',
		'GS' => 'Gansu',
		'NX' => 'Ningxia',
		'QH' => 'Qinghai',
		'XJ' => 'Xinjiang',
		'XZ' => 'Xizang',
		'TW' => 'Taiwan',
		'HK' => 'Hong Kong',
		'MO' => 'Macau');

	function get_wapc_array($bands, $postdata) {

		$wapcArray = array_keys($this->cnProvinces);

		$provinces = array(); // Used for keeping track of which states that are not worked
		foreach ($wapcArray as $state) {                         // Generating array for use in the table
			$provinces[$state]['count'] = 0;                   // Inits each state's count
		}

		$qsl = $this->genfunctions->gen_qsl_from_postdata($postdata);


		foreach ($bands as $band) {
			foreach ($wapcArray as $state) {                   // Generating array for use in the table
				$bandWapc[$state]['Number'] = $state;
				$bandWapc[$state]['Province'] = $this->cnProvinces[$state];
				$bandWapc[$state][$band] = '-';                  // Sets all to dash to indicate no result
			}

			if ($postdata['worked'] != NULL) {
				$wapcBand = $this->getWapcWorked($this->location_list, $band, $postdata);
				foreach ($wapcBand as $line) {
					// B
					if($line->COL_DXCC == '318'){
						$bandWapc[$line->COL_STATE][$band] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("' . $line->COL_STATE . '","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "")\'>W</a></div>';
						$provinces[$line->COL_STATE]['count']++;
					}
					// BS7
					else if($line->COL_DXCC == '506'){
						$bandWapc['HI'][$band] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("HI","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "")\'>W</a></div>';
						$provinces['HI']['count']++;
					}
					// VR
					else if($line->COL_DXCC == '321'){
						$bandWapc['HK'][$band] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("HK","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "")\'>W</a></div>';
						$provinces['HK']['count']++;
					}
					// XX9
					else if($line->COL_DXCC == '152'){
						$bandWapc['MO'][$band] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("MO","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "")\'>W</a></div>';
						$provinces['MO']['count']++;
					}
					// BU-BX/BV9P
					else if($line->COL_DXCC == '386' || $line->COL_DXCC == '505'){
						$bandWapc['TW'][$band] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("TW","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "")\'>W</a></div>';
						$provinces['TW']['count']++;
					}
				}
			}
			if ($postdata['confirmed'] != NULL) {
				$wapcBand = $this->getWapcConfirmed($this->location_list, $band, $postdata);
				foreach ($wapcBand as $line) {
					// B
					if($line->COL_DXCC === '318'){
						$bandWapc[$line->COL_STATE][$band] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("' . $line->COL_STATE . '","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "'.$qsl.'")\'>C</a></div>';
						$provinces[$line->COL_STATE]['count']++;
					}
					// BS7
					else if($line->COL_DXCC === '506'){
						$bandWapc['HI'][$band] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("HI","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "'.$qsl.'")\'>C</a></div>';
						$provinces['HI']['count']++;
					}
					// VR
					else if($line->COL_DXCC == '321'){
						$bandWapc['HK'][$band] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("HK","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "'.$qsl.'")\'>C</a></div>';
						$provinces['HK']['count']++;
					}
					// XX9
					else if($line->COL_DXCC == '152'){
						$bandWapc['MO'][$band] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("MO","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "'.$qsl.'")\'>C</a></div>';
						$provinces['MO']['count']++;
					}
					// BU-BX/BV9P
					else if($line->COL_DXCC == '386' || $line->COL_DXCC == '505'){
						$bandWapc['TW'][$band] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("TW","' . $band . '","All","All","'. $postdata['mode'] . '","WAPC", "'.$qsl.'")\'>C</a></div>';
						$provinces['TW']['count']++;
					}
				}
			}
		}

		// We want to remove the worked states in the list, since we do not want to display them
		if ($postdata['worked'] == NULL) {
			$wapcBand = $this->getWapcWorked($this->location_list, $postdata['band'], $postdata);
			foreach ($wapcBand as $line) {
				unset($bandWapc[$line->COL_STATE]);
			}
		}

		// We want to remove the confirmed states in the list, since we do not want to display them
		if ($postdata['confirmed'] == NULL) {
			$wapcBand = $this->getWapcConfirmed($this->location_list, $postdata['band'], $postdata);
			foreach ($wapcBand as $line) {
				unset($bandWapc[$line->COL_STATE]);
			}
		}

		if ($postdata['notworked'] == NULL) {
			foreach ($wapcArray as $state) {
				if ($provinces[$state]['count'] == 0) {
					unset($bandWapc[$state]);
				};
			}
		}

		if (isset($bandWapc)) {
			return $bandWapc;
		} else {
			return 0;
		}
	}

	/*
	 * Function returns all worked, but not confirmed states
	 * $postdata contains data from the form, in this case Lotw or QSL are used
	 */
	function getWapcWorked($location_list, $band, $postdata) {
		$bindings=[];
		$sql = "SELECT distinct COL_STATE, COL_DXCC FROM " . $this->config->item('table_name') . " thcv
			where station_id in (" . $location_list . ")";

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->addStateToQuery();
		$sql .= $this->genfunctions->addBandToQuery($band,$bindings);

		$sql .= " and not exists (select 1 from ". $this->config->item('table_name') .
			" where station_id in (". $location_list . ")" .
			" and (COL_STATE = thcv.COL_STATE and COL_DXCC = thcv.COL_DXCC)";

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->genfunctions->addBandToQuery($band,$bindings);
		$sql .= $this->genfunctions->addQslToQuery($postdata);
		$sql .= $this->addStateToQuery();
		$sql .= ")";
		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	/*
	 * Function returns all confirmed states on given band and on LoTW or QSL
	 * $postdata contains data from the form, in this case Lotw or QSL are used
	 */
	function getWapcConfirmed($location_list, $band, $postdata) {
		$bindings=[];
		$sql = "SELECT distinct COL_STATE, COL_DXCC FROM " . $this->config->item('table_name') . " thcv
			where station_id in (" . $location_list . ")";

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->addStateToQuery();
		$sql .= $this->genfunctions->addBandToQuery($band,$bindings);
		$sql .= $this->genfunctions->addQslToQuery($postdata);
		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	/*
	 * Function gets worked and confirmed summary on each band on the active stationprofile
	 */
	function get_wapc_summary($bands, $postdata) {
		foreach ($bands as $band) {
			$worked = $this->getSummaryByBand($band, $postdata, $this->location_list);
			$confirmed = $this->getSummaryByBandConfirmed($band, $postdata, $this->location_list);
			$wapcSummary['worked'][$band] = $worked[0]->count;
			$wapcSummary['confirmed'][$band] = $confirmed[0]->count;
		}

		$workedTotal = $this->getSummaryByBand($postdata['band'], $postdata, $this->location_list);
		$confirmedTotal = $this->getSummaryByBandConfirmed($postdata['band'], $postdata, $this->location_list);

		$wapcSummary['worked']['Total'] = $workedTotal[0]->count;
		$wapcSummary['confirmed']['Total'] = $confirmedTotal[0]->count;

		return $wapcSummary;
	}

	function getSummaryByBand($band, $postdata, $location_list) {
		$bindings=[];
		$sql = "SELECT count(
			DISTINCT CASE
				WHEN thcv.COL_DXCC = '318' THEN thcv.COL_STATE
				WHEN thcv.COL_DXCC = '506' THEN 'HI'
				WHEN thcv.COL_DXCC = '321' THEN 'HK'
				WHEN thcv.COL_DXCC = '152' THEN 'MO'
				WHEN thcv.COL_DXCC = '386' THEN 'TW'
				WHEN thcv.COL_DXCC = '505' THEN 'TW'
			END
		) AS count FROM " . $this->config->item('table_name') . " thcv";
		$sql .= " where station_id in (" . $location_list . ")";

		if ($band == 'SAT') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		} else if ($band == 'All') {
			$this->load->model('bands');

			$bandslots = $this->bands->get_worked_bands('wapc');

			$bandslots_list = "'".implode("','",$bandslots)."'";

			$sql .= " and thcv.COL_BAND in (" . $bandslots_list . ")";
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
		} else {
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
			$sql .= " and thcv.COL_BAND = ?";
			$bindings[]=$band;
		}

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->addStateToQuery();

		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	function getSummaryByBandConfirmed($band, $postdata, $location_list) {
		$bindings=[];
		$sql = "SELECT count(
			DISTINCT CASE
				WHEN thcv.COL_DXCC = '318' THEN thcv.COL_STATE
				WHEN thcv.COL_DXCC = '506' THEN 'HI'
				WHEN thcv.COL_DXCC = '321' THEN 'HK'
				WHEN thcv.COL_DXCC = '152' THEN 'MO'
				WHEN thcv.COL_DXCC = '386' THEN 'TW'
				WHEN thcv.COL_DXCC = '505' THEN 'TW'
			END
		) AS count FROM " . $this->config->item('table_name') . " thcv";
		$sql .= " where station_id in (" . $location_list . ")";

		if ($band == 'SAT') {
			$sql .= " and thcv.COL_PROP_MODE = ?";
			$bindings[]=$band;
		} else if ($band == 'All') {
			$this->load->model('bands');
			$bandslots = $this->bands->get_worked_bands('wapc');
			$bandslots_list = "'".implode("','",$bandslots)."'";
			$sql .= " and thcv.COL_BAND in (" . $bandslots_list . ")";
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
		} else {
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
			$sql .= " and thcv.COL_BAND = ?";
			$bindings[]=$band;
		}

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		$sql .= $this->genfunctions->addQslToQuery($postdata);
		$sql .= $this->addStateToQuery();
		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}


	function addStateToQuery() {
		$sql = '';
		$sql .= " and ((COL_DXCC in ('318') and COL_STATE in ('".implode("','", array_keys($this->cnProvinces))."')) OR (COL_DXCC in ('321','152','386','505','506')))";
		return $sql;
	}
}
?>
