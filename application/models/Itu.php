<?php

class ITU extends CI_Model{

	function __construct() {
		$this->load->library('Genfunctions');
	}

	function get_itu_array($bands, $postdata, $location_list, $map = false) {
		$ituZ = array(); // Used for keeping track of which states that are not worked

		for ($i = 1; $i <= 90; $i++) {
			$ituZ[$i]['count'] = 0;                   // Inits each itu zone's count
		}

		$qsl = $this->genfunctions->gen_qsl_from_postdata($postdata);

		// Initialize all bands to dash
		foreach ($bands as $band) {
			if (($postdata['band'] != 'SAT') && ($band == 'SAT')) {
				continue;
			}
			for ($i = 1; $i <= 90; $i++) {
				$bandItu[$i][$band] = '-';                  // Sets all to dash to indicate no result
			}
		}

		// Initialize summary counters only for the bands passed in
		foreach ($bands as $band) {
			if (($postdata['band'] != 'SAT') && ($band == 'SAT')) {
				continue;
			}
			$summary['worked'][$band] = 0;
			$summary['confirmed'][$band] = 0;
		}
		$summary['worked']['Total'] = 0;
		$summary['confirmed']['Total'] = 0;

		// Track unique zone/band combinations for totals
		$workedZones = [];  // [band][zone] = true
		$confirmedZones = []; // [band][zone] = true

		// Create a lookup array for valid bands
		$validBands = array_flip($bands); // ['160m' => true, '80m' => true, etc]

		$itudata = $this->getItuZoneData($location_list, $postdata);
		$itudata_sat = $this->getItuZoneDataSat($location_list, $postdata);

		foreach ($itudata as $itu) {
			// Skip if this band is not in our requested bands list
			if (!isset($validBands[$itu->COL_BAND])) {
				continue;
			}

			$ituZ[$itu->COL_ITUZ]['count']++; // Count each itu zone

			// Check if confirmed based on the confirmation types selected in postdata
			$isConfirmed = false;
			$confirmationLetters = '';
			if (isset($postdata['qsl']) && $postdata['qsl'] == 1 && $itu->qsl == 1) {
				$isConfirmed = true;
				$confirmationLetters .= 'Q';
			}
			if (isset($postdata['lotw']) && $postdata['lotw'] == 1 && $itu->lotw == 1) {
				$isConfirmed = true;
				$confirmationLetters .= 'L';
			}
			if (isset($postdata['eqsl']) && $postdata['eqsl'] == 1 && $itu->eqsl == 1) {
				$isConfirmed = true;
				$confirmationLetters .= 'E';
			}
			if (isset($postdata['qrz']) && $postdata['qrz'] == 1 && $itu->qrz == 1) {
				$isConfirmed = true;
				$confirmationLetters .= 'Z';
			}
			if (isset($postdata['clublog']) && $postdata['clublog'] == 1 && $itu->clublog == 1) {
				$isConfirmed = true;
				$confirmationLetters .= 'C';
			}

			if ($isConfirmed) {
				$bandItu[$itu->COL_ITUZ][$itu->COL_BAND] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $itu->COL_ITUZ) . '","' . $itu->COL_BAND . '","All", "All","'. $postdata['mode'] . '","ITUZone","'.$qsl.'")\'>' . $confirmationLetters . '</a></div>';
				// Track confirmed zones for summary
				if (!isset($confirmedZones[$itu->COL_BAND][$itu->COL_ITUZ])) {
					$confirmedZones[$itu->COL_BAND][$itu->COL_ITUZ] = true;
					$summary['confirmed'][$itu->COL_BAND]++;
				}
			} else {
				if ($postdata['worked'] != NULL) {
					$bandItu[$itu->COL_ITUZ][$itu->COL_BAND] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $itu->COL_ITUZ) . '","' . $itu->COL_BAND . '","All", "All","'. $postdata['mode'] . '","ITUZone","")\'>W</a></div>';
				}
			}

			// Track worked zones for summary
			if (!isset($workedZones[$itu->COL_BAND][$itu->COL_ITUZ])) {
				$workedZones[$itu->COL_BAND][$itu->COL_ITUZ] = true;
				$summary['worked'][$itu->COL_BAND]++;
			}
		}

		if ($postdata['band'] == 'SAT') {
			foreach ($itudata_sat as $itu) {
				// Skip if this band is not in our requested bands list
				if (!isset($validBands[$itu->COL_BAND])) {
					continue;
				}

				$ituZ[$itu->COL_ITUZ]['count']++; // Count each itu zone

				// Check if confirmed based on the confirmation types selected in postdata
				$isConfirmed = false;
				$confirmationLetters = '';
				if (isset($postdata['qsl']) && $postdata['qsl'] == 1 && $itu->qsl == 1) {
					$isConfirmed = true;
					$confirmationLetters .= 'Q';
				}
				if (isset($postdata['lotw']) && $postdata['lotw'] == 1 && $itu->lotw == 1) {
					$isConfirmed = true;
					$confirmationLetters .= 'L';
				}
				if (isset($postdata['eqsl']) && $postdata['eqsl'] == 1 && $itu->eqsl == 1) {
					$isConfirmed = true;
					$confirmationLetters .= 'E';
				}
				if (isset($postdata['qrz']) && $postdata['qrz'] == 1 && $itu->qrz == 1) {
					$isConfirmed = true;
					$confirmationLetters .= 'Z';
				}
				if (isset($postdata['clublog']) && $postdata['clublog'] == 1 && $itu->clublog == 1) {
					$isConfirmed = true;
					$confirmationLetters .= 'C';
				}

				if ($isConfirmed) {
					$bandItu[$itu->COL_ITUZ][$itu->COL_BAND] = '<div class="bg-success awardsBgSuccess"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $itu->COL_ITUZ) . '","' . $itu->COL_BAND . '","All", "All","'. $postdata['mode'] . '","ITUZone","'.$qsl.'")\'>' . $confirmationLetters . '</a></div>';
					// Track confirmed zones for summary
					if (!isset($confirmedZones[$itu->COL_BAND][$itu->COL_ITUZ])) {
						$confirmedZones[$itu->COL_BAND][$itu->COL_ITUZ] = true;
						$summary['confirmed'][$itu->COL_BAND]++;
					}
				} else {
					if ($postdata['worked'] != NULL) {
						$bandItu[$itu->COL_ITUZ][$itu->COL_BAND] = '<div class="bg-danger awardsBgWarning"><a href=\'javascript:displayContacts("' . str_replace("&", "%26", $itu->COL_ITUZ) . '","' . $itu->COL_BAND . '","All", "All","'. $postdata['mode'] . '","ITUZone","")\'>W</a></div>';
					}
				}

				// Track worked zones for summary
				if (!isset($workedZones[$itu->COL_BAND][$itu->COL_ITUZ])) {
					$workedZones[$itu->COL_BAND][$itu->COL_ITUZ] = true;
					$summary['worked'][$itu->COL_BAND]++;
				}
			}
		}

		// Calculate totals across all bands (excluding SAT)
		$totalWorkedZones = [];
		$totalConfirmedZones = [];
		foreach ($workedZones as $band => $zones) {
			foreach ($zones as $zone => $true) {
				if (!isset($totalWorkedZones[$zone])) {
					$totalWorkedZones[$zone] = true;
					if ($band === 'SAT') {
						continue;
					}
					$totalWorkedZonesExSat[$zone] = true; // For calculating total worked excluding SAT
					$summary['worked']['Total']++;
				}
			}
		}
		foreach ($confirmedZones as $band => $zones) {
			foreach ($zones as $zone => $true) {
				if (!isset($totalConfirmedZones[$zone])) {
					$totalConfirmedZones[$zone] = true;
					if ($band === 'SAT') {
						continue;
					}
					$totalConfirmedZonesExSat[$zone] = true; // For calculating total worked excluding SAT
					$summary['confirmed']['Total']++;
				}
			}
		}

		// Remove zones based on postdata filters
		for ($i = 1; $i <= 90; $i++) {
			// Remove not-worked zones if filter is disabled
			if ($postdata['notworked'] == NULL && $ituZ[$i]['count'] == 0) {
				unset($bandItu[$i]);
				continue;
			}

			// Remove worked-only zones if filter is disabled
			if ($postdata['worked'] == NULL && $ituZ[$i]['count'] > 0 && !isset($totalConfirmedZones[$i])) {
				unset($bandItu[$i]);
				continue;
			}

			// Remove confirmed zones if filter is disabled
			if ($postdata['confirmed'] == NULL && isset($totalConfirmedZones[$i])) {
				unset($bandItu[$i]);
				continue;
			}
		}

		// If this is for the map, return simplified format
		if ($map) {
			$mapZones = [];
			if ($bands[0] == 'SAT') {
				for ($i = 1; $i <= 90; $i++) {
					if ($ituZ[$i]['count'] == 0) {
						$mapZones[$i-1] = '-';  // Not worked
					} elseif (isset($confirmedZones['SAT'][$i])) {
						$mapZones[$i-1] = 'C';  // Confirmed
					} else {
						$mapZones[$i-1] = 'W';  // Worked but not confirmed
					}
				}
			} else {
				for ($i = 1; $i <= 90; $i++) {
					if (isset($totalConfirmedZonesExSat[$i])) {
						$mapZones[$i-1] = 'C';  // Confirmed
					} else if (isset($totalWorkedZonesExSat[$i])) {
						$mapZones[$i-1] = 'W';  // Worked but not confirmed
					} else {
						$mapZones[$i-1] = '-';  // Not worked
					}
				}
			}
			return $mapZones;
		}

		if (isset($bandItu)) {
			// Return both the band data and summary
			return ['bands' => $bandItu, 'summary' => $summary];
		} else {
			return 0;
		}
	}

	function getItuZoneData($location_list, $postdata) {
		$bindings=[];
		$sql = "SELECT thcv.COL_ITUZ, thcv.COL_BAND,
			MAX(case when thcv.COL_LOTW_QSL_RCVD ='Y' then 1 else 0 end) as lotw,
			MAX(case when thcv.COL_QSL_RCVD = 'Y' then 1 else 0 end) as qsl,
			MAX(case when thcv.COL_EQSL_QSL_RCVD = 'Y' then 1 else 0 end) as eqsl,
			MAX(case when thcv.COL_QRZCOM_QSO_DOWNLOAD_STATUS= 'Y' then 1 else 0 end) as qrz,
			MAX(case when thcv.COL_CLUBLOG_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as clublog
		FROM " . $this->config->item('table_name') . " thcv
			where station_id in (" . $location_list . ") and COL_ITUZ <= 90 and COL_ITUZ <> ''";

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		if ($postdata['datefrom'] != NULL) {
			$sql .= " and COL_TIME_ON >= ?";
			$bindings[]=$postdata['datefrom'] . ' 00:00:00';
		}

		if ($postdata['dateto'] != NULL) {
			$sql .= " and COL_TIME_ON <= ?";
			$bindings[]=$postdata['dateto'] . ' 23:59:59';
		}

		$sql .= " and (COL_PROP_MODE != 'SAT' or COL_PROP_MODE is NULL)";

		$sql .= " GROUP BY thcv.COL_ITUZ, thcv.COL_BAND";

		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

	function getItuZoneDataSat($location_list, $postdata) {
		$bindings=[];
		$sql = "SELECT thcv.COL_ITUZ, 'SAT' as COL_BAND,
			MAX(case when thcv.COL_LOTW_QSL_RCVD ='Y' then 1 else 0 end) as lotw,
			MAX(case when thcv.COL_QSL_RCVD = 'Y' then 1 else 0 end) as qsl,
			MAX(case when thcv.COL_EQSL_QSL_RCVD = 'Y' then 1 else 0 end) as eqsl,
			MAX(case when thcv.COL_QRZCOM_QSO_DOWNLOAD_STATUS= 'Y' then 1 else 0 end) as qrz,
			MAX(case when thcv.COL_CLUBLOG_QSO_DOWNLOAD_STATUS = 'Y' then 1 else 0 end) as clublog
		FROM " . $this->config->item('table_name') . " thcv
			where station_id in (" . $location_list . ") and COL_ITUZ <= 90 and COL_ITUZ <> ''";

		if ($postdata['mode'] != 'All') {
			$sql .= " and (COL_MODE = ? or COL_SUBMODE = ?)";
			$bindings[]=$postdata['mode'];
			$bindings[]=$postdata['mode'];
		}

		if ($postdata['datefrom'] != NULL) {
			$sql .= " and COL_TIME_ON >= ?";
			$bindings[]=$postdata['datefrom'] . ' 00:00:00';
		}

		if ($postdata['dateto'] != NULL) {
			$sql .= " and COL_TIME_ON <= ?";
			$bindings[]=$postdata['dateto'] . ' 23:59:59';
		}

		$sql .= " and COL_PROP_MODE = 'SAT'";

		$sql .= " GROUP BY thcv.COL_ITUZ";

		$query = $this->db->query($sql,$bindings);

		return $query->result();
	}

}
