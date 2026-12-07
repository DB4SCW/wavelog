<?php

class IOTA extends CI_Model {
	function __construct() {
		$this->load->library('Genfunctions');
	}

	function get_iota_array($iotaArray, $bands, $postdata, $location_list) {
		$iotaMatrix = [];
		foreach ($bands as $band) {             	// Looping through bands and iota to generate the array needed for display
			if (($postdata['band'] != 'SAT') && ($band == 'SAT')) {
				continue;
			}
			foreach ($iotaArray as $iota) {
				$iotaMatrix[$iota->Tag]['prefix'] = $iota->Prefix;
				$iotaMatrix[$iota->Tag]['name'] = $iota->Name;
				if ($postdata['includedeleted'])
					$iotaMatrix[$iota->Tag]['Deleted'] = isset($iota->Status) && $iota->Status == 'D' ? "<div class='alert-danger'>Y</div>" : '';
				$iotaMatrix[$iota->Tag][$band] = '-';
			}

			// If worked is checked, we add worked iotas to the array
			if ($postdata['worked'] != NULL) {
				$workedIota = $this->getIotaBandWorked($location_list, $band, $postdata);
				foreach ($workedIota as $wiota) {
					$iotaMatrix[$wiota->tag][$band] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("'.$wiota->tag.'","'. $band . '","All","All","'. $postdata['mode'] . '","IOTA")\'>W</a></div>';
				}
			}

			// If confirmed is checked, we add confirmed iotas to the array
			if ($postdata['confirmed'] != NULL) {
				$confirmedIota = $this->getIotaBandConfirmed($location_list, $band, $postdata);
				foreach ($confirmedIota as $ciota) {
					$iotaMatrix[$ciota->tag][$band] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("'.$ciota->tag.'","'. $band . '","All","All","'. $postdata['mode'] . '","IOTA")\'>C</a></div>';
				}
			}
		}

		// We want to remove the worked iotas in the list, since we do not want to display them
		if ($postdata['worked'] == NULL) {
			$workedIota = $this->getIotaWorked($location_list, $postdata);
			foreach ($workedIota as $wiota) {
				if (array_key_exists($wiota->tag, $iotaMatrix)) {
					unset($iotaMatrix[$wiota->tag]);
				}
			}
		}

		// We want to remove the confirmed iotas in the list, since we do not want to display them
		if ($postdata['confirmed'] == NULL) {
			$confirmedIOTA = $this->getIotaConfirmed($location_list, $postdata);
			foreach ($confirmedIOTA as $ciota) {
				if (array_key_exists($ciota->tag, $iotaMatrix)) {
					unset($iotaMatrix[$ciota->tag]);
				}
			}
		}

		if (isset($iotaMatrix)) {
			return $iotaMatrix;
		} else {
			return 0;
		}
	}

	function getIotaBandConfirmed($location_list, $band, $postdata) {
		$binding = [];

		$sql = "SELECT distinct UPPER(COL_IOTA) as tag FROM " . $this->config->item('table_name') . " thcv
			join iota on thcv.COL_IOTA = iota.Tag
			where station_id in (" . $location_list . ") and thcv.COL_IOTA is not null";

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$binding[] = $postdata['mode'];
			$binding[] = $postdata['mode'];
		}
		if ($band == 'SAT') {
			$sql .= " and COL_PROP_MODE='SAT'";
		} else {
			$sql.=" and (COL_PROP_MODE!='SAT' or COL_PROP_MODE is null)";
		}

		$sql .= $this->genfunctions->addBandToQuery($band,$binding);

		if ($postdata['includedeleted'] == NULL) {
			$sql .= " and coalesce(iota.Status, '') <> 'D'";
		}

		$sql .= $this->genfunctions->addQslToQuery($postdata);
		$sql .= $this->addContinentsToQuery($postdata);

		$query = $this->db->query($sql, $binding);

		return $query->result();
	}

	function getIotaBandWorked($location_list, $band, $postdata) {
		$binding = [];

		$sql = 'SELECT distinct UPPER(COL_IOTA) as tag FROM ' . $this->config->item('table_name'). ' thcv
			join iota on thcv.COL_IOTA = iota.Tag
			where station_id in (' . $location_list .
			') and thcv.COL_IOTA is not null';

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$binding[] = $postdata['mode'];
			$binding[] = $postdata['mode'];
		}
		if ($band == 'SAT') {
			$sql .= " and COL_PROP_MODE='SAT'";
		} else {
			$sql.=" and (COL_PROP_MODE!='SAT' or COL_PROP_MODE is null)";
		}

		$sql .= $this->genfunctions->addBandToQuery($band,$binding);

		if ($postdata['includedeleted'] == NULL) {
			$sql .= " and coalesce(iota.Status, '') <> 'D'";
		}

		$sql .= $this->addContinentsToQuery($postdata);

		$query = $this->db->query($sql, $binding);

		return $query->result();
	}

	function fetchIota($postdata, $location_list) {
		$binding = [];

		$sql = "select Tag, Name, Prefix, DXCCID, Status, Lat1, Lat2, Lon1, Lon2 from iota where 1=1";

		if ($postdata['includedeleted'] == NULL) {
			$sql .= " and coalesce(iota.Status, '') <> 'D'";
		}

		$sql .= $this->addContinentsToQuery($postdata);

		if ($postdata['notworked'] == NULL) {
			$sql .= " and exists (select 1 from " . $this->config->item('table_name') . " where station_id in (". $location_list . ") and COL_IOTA = iota.Tag";

			if ($postdata['mode'] != 'All') {
				$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
				$binding[] = $postdata['mode'];
				$binding[] = $postdata['mode'];
			}

			if ($postdata['band'] != 'All') {
				if ($postdata['band'] == 'SAT') {
					$sql .= " and COL_PROP_MODE = ?";
					$binding[] = $postdata['band'];
				} else {
					$sql .= " and (COL_PROP_MODE !='SAT' or COL_PROP_MODE is NULL)";
					$sql .= " and COL_BAND = ?";
					$binding[] = $postdata['band'];
				}
			} else {
				$sql.=" and (COL_PROP_MODE != 'SAT' or COL_PROP_MODE is null)";
			}
			$sql .= ")";
		}

		$sql .= ' order by tag';
		$query = $this->db->query($sql, $binding);

		return $query->result();
	}

	/*
	 * The full IOTA directory with bounding boxes only — no QSO or
	 * worked/confirmed status. Powers the optional rectangle overlay on the
	 * Activation Planner map. Deleted references (status 'D') are excluded.
	 */
	function get_directory() {
		$sql = "select Tag, Name, Prefix, Lat1, Lat2, Lon1, Lon2 from iota where coalesce(Status, '') <> 'D' order by Tag";
		$query = $this->db->query($sql);

		$result = [];
		foreach ($query->result() as $row) {
			$result[] = [
				'tag'     => $row->Tag,
				'name'    => mb_convert_case($row->Name, MB_CASE_TITLE, 'UTF-8'),
				'prefix'  => $row->Prefix,
				'lat1'    => $row->Lat1 !== null ? (float) $row->Lat1 : null,
				'lat2'    => $row->Lat2 !== null ? (float) $row->Lat2 : null,
				'lon1'    => $row->Lon1 !== null ? (float) $row->Lon1 : null,
				'lon2'    => $row->Lon2 !== null ? (float) $row->Lon2 : null,
			];
		}

		return $result;
	}

	function getIotaWorked($location_list, $postdata) {
		$binding = [];

		$sql = "SELECT distinct UPPER(COL_IOTA) as tag FROM " . $this->config->item('table_name') . " thcv
			join iota on thcv.COL_IOTA = iota.Tag
			where station_id in (" . $location_list . ") and thcv.COL_IOTA is not null
			and not exists (select 1 from ". $this->config->item('table_name') . " where station_id in (". $location_list . ") and COL_IOTA = thcv.COL_IOTA)";

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$binding[] = $postdata['mode'];
			$binding[] = $postdata['mode'];
		}
		if ($postdata['band'] == 'SAT') {
			$sql .= " and COL_PROP_MODE='SAT'";
		} else {
			$sql.=" and (COL_PROP_MODE!='SAT' or COL_PROP_MODE is null)";
		}

		$sql .= $this->genfunctions->addBandToQuery($postdata['band'],$binding);

		if ($postdata['includedeleted'] == NULL) {
			$sql .= " and coalesce(iota.Status, '') <> 'D'";
		}

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$binding[] = $postdata['mode'];
			$binding[] = $postdata['mode'];
		}

		$sql .= $this->addContinentsToQuery($postdata);

		$query = $this->db->query($sql, $binding);

		return $query->result();
	}

	function getIotaConfirmed($location_list, $postdata) {
		$binding = [];

		$sql = "SELECT distinct UPPER(COL_IOTA) as tag FROM " . $this->config->item('table_name') . " thcv
			join iota on thcv.COL_IOTA = iota.Tag
			where station_id in (" . $location_list . ") and thcv.COL_IOTA is not null";
		$sql .= $this->genfunctions->addQslToQuery($postdata);

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$binding[] = $postdata['mode'];
			$binding[] = $postdata['mode'];
		}
		if ($postdata['band'] == 'SAT') {
			$sql .= " and COL_PROP_MODE='SAT'";
		} else {
			$sql.=" and (COL_PROP_MODE!='SAT' or COL_PROP_MODE is null)";
		}

		if ($postdata['includedeleted'] == NULL) {
			$sql .= " and coalesce(iota.Status, '') <> 'D'";
		}

		$sql .= $this->addContinentsToQuery($postdata);

		$sql .= $this->genfunctions->addBandToQuery($postdata['band'],$binding);
		$sql .= $this->genfunctions->addQslToQuery($postdata);

		$query = $this->db->query($sql, $binding);

		return $query->result();
	}

	// Made function instead of repeating this several times
	function addContinentsToQuery($postdata) {
		$sql = '';
		if ($postdata['Africa'] == NULL) {
			$sql .= " and left(Tag, 2) <> 'AF'";
		}

		if ($postdata['Europe'] == NULL) {
			$sql .= " and left(Tag, 2) <> 'EU'";
		}

		if ($postdata['Asia'] == NULL) {
			$sql .= " and left(Tag, 2) <> 'AS'";
		}

		if ($postdata['SouthAmerica'] == NULL) {
			$sql .= " and left(Tag, 2) <> 'SA'";
		}

		if ($postdata['NorthAmerica'] == NULL) {
			$sql .= " and left(Tag, 2) <> 'NA'";
		}

		if ($postdata['Oceania'] == NULL) {
			$sql .= " and left(Tag, 2) <> 'OC'";
		}

		if ($postdata['Antarctica'] == NULL) {
			$sql .= " and left(Tag, 2) <> 'AN'";
		}
		return $sql;
	}

	/*
	 * Function gets worked and confirmed summary on each band on the active stationprofile
	 */
	function get_iota_summary($bands, $postdata, $location_list) {
		foreach ($bands as $band) {
			$worked = $this->getSummaryByBand($band, $postdata, $location_list);
			$confirmed = $this->getSummaryByBandConfirmed($band, $postdata, $location_list);
			$iotaSummary['worked'][$band] = $worked[0]->count;
			$iotaSummary['confirmed'][$band] = $confirmed[0]->count;
		}

		$workedTotal = $this->getSummaryByBand($postdata['band'], $postdata, $location_list);
		$confirmedTotal = $this->getSummaryByBandConfirmed($postdata['band'], $postdata, $location_list);

		$iotaSummary['worked']['Total'] = $workedTotal[0]->count;
		$iotaSummary['confirmed']['Total'] = $confirmedTotal[0]->count;

		return $iotaSummary;
	}

	function getSummaryByBand($band, $postdata, $location_list) {
		$binding = [];

		$sql = "SELECT count(distinct UPPER(thcv.COL_IOTA)) as count FROM " . $this->config->item('table_name') . " thcv";
		$sql .= ' join iota on thcv.COL_IOTA = iota.Tag';
		$sql .= " where station_id in (" . $location_list . ")";
		if ($band == 'SAT') {
			$sql .= " and thcv.COL_PROP_MODE = ?";
			$binding[] = $band;
		} else if ($band == 'All') {
			$this->load->model('bands');
			$bandslots = $this->bands->get_worked_bands('iota');
			$bandslots_list = "'".implode("','",$bandslots)."'";
			$sql .= " and thcv.COL_BAND in (" . $bandslots_list . ")";
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
		} else {
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
			$sql .= " and thcv.COL_BAND = ?";
			$binding[] = $band;
		}
		if ($postdata['includedeleted'] == NULL) {
			$sql .= " and coalesce(iota.Status, '') <> 'D'";
		}
		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$binding[] = $postdata['mode'];
			$binding[] = $postdata['mode'];
		}
		$sql .= $this->addContinentsToQuery($postdata);
		$query = $this->db->query($sql, $binding);
		return $query->result();
	}

	function getSummaryByBandConfirmed($band, $postdata, $location_list) {
		$binding = [];

		$sql = "SELECT count(distinct thcv.COL_IOTA) as count FROM " . $this->config->item('table_name') . " thcv";
		$sql .= ' join iota on thcv.COL_IOTA = iota.Tag';
		$sql .= " where station_id in (" . $location_list . ")";
		if ($band == 'SAT') {
			$sql .= " and thcv.COL_PROP_MODE = ?";
			$binding[] = $band;
		} else if ($band == 'All') {
			$this->load->model('bands');
			$bandslots = $this->bands->get_worked_bands('iota');
			$bandslots_list = "'".implode("','",$bandslots)."'";
			$sql .= " and thcv.COL_BAND in (" . $bandslots_list . ")";
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
		} else {
			$sql .= " and (thcv.COL_PROP_MODE !='SAT' or thcv.COL_PROP_MODE is NULL)";
			$sql .= " and thcv.COL_BAND = ?";
			$binding[] = $band;
		}
		if ($postdata['includedeleted'] == NULL) {
			$sql .= " and coalesce(iota.Status, '') <> 'D'";
		}
		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$binding[] = $postdata['mode'];
			$binding[] = $postdata['mode'];
		}
		$sql .= $this->addContinentsToQuery($postdata);
		$sql .= $this->genfunctions->addQslToQuery($postdata);
		$query = $this->db->query($sql, $binding);

		return $query->result();
	}

}
?>
