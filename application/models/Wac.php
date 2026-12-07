<?php

class Wac extends CI_Model{

	private $validContinents = ['AF', 'AN', 'AS', 'EU', 'NA', 'OC', 'SA'];

	function __construct() {
		if(!$this->load->is_loaded('Genfunctions')) {
			$this->load->library('Genfunctions');
		}
	}

	/*
	 * Gets all WAC data with confirmation status in efficient query using MAX aggregation
	 */
	function getWacData($location_list, $postdata) {
		$bindings = [];
		$sql = "SELECT thcv.COL_CONT, thcv.COL_BAND,
			MAX(case when thcv.COL_LOTW_QSL_RCVD ='Y' then 1 else 0 end) as lotw,
			MAX(case when thcv.COL_QSL_RCVD = 'Y' then 1 else 0 end) as qsl,
			MAX(case when thcv.COL_EQSL_QSL_RCVD = 'Y' then 1 else 0 end) as eqsl,
			MAX(case when thcv.COL_QRZCOM_QSO_DOWNLOAD_STATUS= 'Y' then 1 else 0 end) as qrz,
			MAX(case when thcv.COL_CLUBLOG_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as clublog
		FROM " . $this->config->item('table_name') . " thcv
		WHERE station_id IN (" . $location_list . ")
		AND thcv.COL_CONT IN ('AF', 'EU', 'AS', 'SA', 'NA', 'OC', 'AN')
		AND thcv.COL_CONT != ''";

		// Mode filter
		if ($postdata['mode'] != 'All') {
			$sql .= " AND (thcv.COL_MODE = ? OR thcv.COL_SUBMODE = ?)";
			$bindings[] = $postdata['mode'];
			$bindings[] = $postdata['mode'];
		}

		$sql .= " AND (thcv.COL_PROP_MODE != 'SAT' or thcv.COL_PROP_MODE is NULL)";

		$sql .= " GROUP BY thcv.COL_CONT, thcv.COL_BAND";

		$query = $this->db->query($sql, $bindings);
		return $query->result();
	}

	/*
	 * Gets all WAC satellite data with confirmation status
	 */
	function getWacDataSat($location_list, $postdata) {
		$bindings = [];
		$sql = "SELECT thcv.COL_CONT, 'SAT' as COL_BAND,
			MAX(case when thcv.COL_LOTW_QSL_RCVD ='Y' then 1 else 0 end) as lotw,
			MAX(case when thcv.COL_QSL_RCVD = 'Y' then 1 else 0 end) as qsl,
			MAX(case when thcv.COL_EQSL_QSL_RCVD = 'Y' then 1 else 0 end) as eqsl,
			MAX(case when thcv.COL_QRZCOM_QSO_DOWNLOAD_STATUS= 'Y' then 1 else 0 end) as qrz,
			MAX(case when thcv.COL_CLUBLOG_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as clublog
		FROM " . $this->config->item('table_name') . " thcv
		LEFT JOIN satellite on thcv.COL_SAT_NAME = satellite.name
		WHERE station_id IN (" . $location_list . ")
		AND thcv.COL_CONT IN ('AF', 'EU', 'AS', 'SA', 'NA', 'OC', 'AN')
		AND thcv.COL_CONT != ''";

		// Mode filter
		if ($postdata['mode'] != 'All') {
			$sql .= " AND (thcv.COL_MODE = ? OR thcv.COL_SUBMODE = ?)";
			$bindings[] = $postdata['mode'];
			$bindings[] = $postdata['mode'];
		}

		// Satellite filter
		if ($postdata['sat'] != 'All') {
			$sql .= " AND thcv.COL_SAT_NAME = ?";
			$bindings[] = $postdata['sat'];
		}

		// Orbit filter
		$sql .= $this->addOrbitToQuery($postdata, $bindings);

		$sql .= " AND thcv.COL_PROP_MODE = 'SAT'";

		$sql .= " GROUP BY thcv.COL_CONT";

		$query = $this->db->query($sql, $bindings);
		return $query->result();
	}

	function get_wac_array($bands, $postdata, $location_list) {
		$qsl = $this->genfunctions->gen_qsl_from_postdata($postdata);

		// Initialize matrix with all continents
		foreach ($this->validContinents as $cont) {
			foreach ($bands as $band) {
				if (($postdata['band'] != 'SAT') && ($band == 'SAT')) {
					continue;
				}
				$wacMatrix[$cont][$band] = '-';
			}
		}

		// Initialize summary counters
		foreach ($bands as $band) {
			if (($postdata['band'] != 'SAT') && ($band == 'SAT')) {
				continue;
			}
			$summary['worked'][$band] = 0;
			$summary['confirmed'][$band] = 0;
		}
		$summary['worked']['Total'] = 0;
		$summary['confirmed']['Total'] = 0;

		// Track unique continent/band combinations
		$workedContinents = [];  // [band][continent] => true
		$confirmedContinents = []; // [band][continent] => true

		// Track worked status for each continent
		$continentWorkedStatus = []; // [continent] => count

		// Create a lookup array for valid bands
		$validBands = array_flip($bands);

		// Get all WAC data in efficient queries
		$wacData = $this->getWacData($location_list, $postdata);

		// Process regular band data
		foreach ($wacData as $wac) {
			// Skip if this band is not in our requested bands list
			if (!isset($validBands[$wac->COL_BAND])) {
				continue;
			}

			// Track worked status for this continent
			if (!isset($continentWorkedStatus[$wac->COL_CONT])) {
				$continentWorkedStatus[$wac->COL_CONT] = 0;
			}
			$continentWorkedStatus[$wac->COL_CONT]++;

			// Check if confirmed based on the confirmation types selected in postdata
			$isConfirmed = false;
			$confirmationLetters = '';
			if (isset($postdata['qsl']) && $postdata['qsl'] == 1 && $wac->qsl > 0) {
				$isConfirmed = true;
				$confirmationLetters .= 'Q';
			}
			if (isset($postdata['lotw']) && $postdata['lotw'] == 1 && $wac->lotw > 0) {
				$isConfirmed = true;
				$confirmationLetters .= 'L';
			}
			if (isset($postdata['eqsl']) && $postdata['eqsl'] == 1 && $wac->eqsl > 0) {
				$isConfirmed = true;
				$confirmationLetters .= 'E';
			}
			if (isset($postdata['qrz']) && $postdata['qrz'] == 1 && $wac->qrz > 0) {
				$isConfirmed = true;
				$confirmationLetters .= 'Z';
			}
			if (isset($postdata['clublog']) && $postdata['clublog'] == 1 && $wac->clublog > 0) {
				$isConfirmed = true;
				$confirmationLetters .= 'C';
			}

			if ($isConfirmed) {
				$wacMatrix[$wac->COL_CONT][$wac->COL_BAND] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $wac->COL_CONT) . '","' . $wac->COL_BAND . '","All", "All","'. $postdata['mode'] . '","WAC","'.$qsl.'","","")\'>'.$confirmationLetters.'</a></div>';
				// Track confirmed continents for summary
				if (!isset($confirmedContinents[$wac->COL_BAND][$wac->COL_CONT])) {
					$confirmedContinents[$wac->COL_BAND][$wac->COL_CONT] = true;
					$summary['confirmed'][$wac->COL_BAND]++;
				}
			} else {
				$wacMatrix[$wac->COL_CONT][$wac->COL_BAND] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $wac->COL_CONT) . '","' . $wac->COL_BAND . '","All", "All","'. $postdata['mode'] . '","WAC","","","")\'>W</a></div>';
			}

			// Track worked continents for summary
			if (!isset($workedContinents[$wac->COL_BAND][$wac->COL_CONT])) {
				$workedContinents[$wac->COL_BAND][$wac->COL_CONT] = true;
				$summary['worked'][$wac->COL_BAND]++;
			}
		}

		// Process SAT data if needed
		if ($postdata['band'] == 'SAT') {
			if (in_array('SAT', $bands)) {
				$wacDataSat = $this->getWacDataSat($location_list, $postdata);

				foreach ($wacDataSat as $wac) {
					// Track worked status for this continent
					if (!isset($continentWorkedStatus[$wac->COL_CONT])) {
						$continentWorkedStatus[$wac->COL_CONT] = 0;
					}
					$continentWorkedStatus[$wac->COL_CONT]++;

					// Check if confirmed based on the confirmation types selected in postdata
					$isConfirmed = false;
					$confirmationLetters = '';
					if (isset($postdata['qsl']) && $postdata['qsl'] == 1 && $wac->qsl > 0) {
						$isConfirmed = true;
						$confirmationLetters .= 'Q';
					}
					if (isset($postdata['lotw']) && $postdata['lotw'] == 1 && $wac->lotw > 0) {
						$isConfirmed = true;
						$confirmationLetters .= 'L';
					}
					if (isset($postdata['eqsl']) && $postdata['eqsl'] == 1 && $wac->eqsl > 0) {
						$isConfirmed = true;
						$confirmationLetters .= 'E';
					}
					if (isset($postdata['qrz']) && $postdata['qrz'] == 1 && $wac->qrz > 0) {
						$isConfirmed = true;
						$confirmationLetters .= 'Z';
					}
					if (isset($postdata['clublog']) && $postdata['clublog'] == 1 && $wac->clublog > 0) {
						$isConfirmed = true;
						$confirmationLetters .= 'C';
					}

					if ($isConfirmed) {
						$wacMatrix[$wac->COL_CONT]['SAT'] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $wac->COL_CONT) . '","SAT",'.js_escape($postdata['sat']).', '.js_escape($postdata['orbit']).','. js_escape($postdata['mode']) . ',"WAC",'.js_escape($qsl).',"","")\'>'.$confirmationLetters.'</a></div>';
						// Track confirmed continents for summary
						if (!isset($confirmedContinents['SAT'][$wac->COL_CONT])) {
							$confirmedContinents['SAT'][$wac->COL_CONT] = true;
							$summary['confirmed']['SAT']++;
						}
					} else {
						if ($postdata['worked'] != NULL) {
							$wacMatrix[$wac->COL_CONT]['SAT'] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $wac->COL_CONT) . '","SAT",'.js_escape($postdata['sat']).', '.js_escape($postdata['orbit']).','. js_escape($postdata['mode']) . ',"WAC","","","")\'>W</a></div>';
						}
					}

					// Track worked continents for summary
					if (!isset($workedContinents['SAT'][$wac->COL_CONT])) {
						$workedContinents['SAT'][$wac->COL_CONT] = true;
						$summary['worked']['SAT']++;
					}
				}
			}
		}

		// Calculate totals across all bands (excluding SAT)
		$totalWorkedContinents = [];
		$totalConfirmedContinents = [];
		foreach ($workedContinents as $band => $continents) {
			foreach ($continents as $cont => $true) {
				if (!isset($totalWorkedContinents[$cont])) {
					$totalWorkedContinents[$cont] = true;
					if ($band === 'SAT') {
						continue;
					}
					$summary['worked']['Total']++;
				}
			}
		}
		foreach ($confirmedContinents as $band => $continents) {
			foreach ($continents as $cont => $true) {
				if (!isset($totalConfirmedContinents[$cont])) {
					$totalConfirmedContinents[$cont] = true;
					if ($band === 'SAT') {
						continue;
					}
					$summary['confirmed']['Total']++;
				}
			}
		}

		if (isset($wacMatrix)) {
			// Return both the matrix data and summary
			return ['matrix' => $wacMatrix, 'summary' => $summary];
		} else {
			return ['matrix' => [], 'summary' => $summary];
		}
	}

	/*
	 * Function gets worked and confirmed summary on each band on the active stationprofile
	 * This is now integrated into get_wac_array for efficiency
	 */
	function get_wac_summary($bands, $postdata, $location_list) {
		$result = $this->get_wac_array($bands, $postdata, $location_list);
		return $result['summary'];
	}

	// Adds orbit type to query
	function addOrbitToQuery($postdata,&$binding) {
		$sql = '';
		if ($postdata['orbit'] != 'All') {
			$sql .= ' AND satellite.orbit = ?';
			$binding[]=$postdata['orbit'];
		}
		return $sql;
	}

}
