<?php

class VUCC extends CI_Model
{

	private $logbooks_locations_array;
	public function __construct()
	{
		$this->load->model('logbooks_model');
		$this->logbooks_locations_array = $this->logbooks_model->list_logbook_relationships($this->session->userdata('active_station_logbook'));
	}

    /*
     *  Fetches worked and confirmed gridsquare on each band and total
     */
    function get_vucc_array($data) {
        $vuccArray = $this->fetchVucc($data);

        if (isset($vuccArray)) {
            return $vuccArray;
        } else {
            return 0;
        }
    }

    /*
     * Builds the array to display worked/confirmed vucc on award page
     */
    function fetchVucc($data) {
        // Use associative arrays for O(1) lookups instead of O(n) in_array()
        $totalGridWorked = [];
        $totalGridConfirmed = [];
        $workedGrids = [];
        $confirmedGrids = [];

        // Create a lookup array for valid bands
        $validBands = array_flip($data['worked_bands']);

        // Get combined data (2 queries instead of 4 per band)
        $combinedData = $this->get_vucc_combined_data_all_bands();
		$combinedData2 = $this->get_vucc_combined_data_sat();

        // Process col_gridsquare data
        if (!empty($combinedData['gridsquare'])) {
            foreach ($combinedData['gridsquare'] as $row) {
                $grid = $row['gridsquare'];
                $band = $row['COL_BAND'];

                // Skip if this band is not in our requested bands list
                if (!isset($validBands[$band])) {
                    continue;
                }

                // Always add to worked
                $totalGridWorked[$grid] = true;
                if (!isset($workedGrids[$band][$grid])) {
                    $workedGrids[$band][$grid] = true;
                }

                // Add to confirmed if flagged
                if ($row['confirmed']) {
                    $totalGridConfirmed[$grid] = true;
                    if (!isset($confirmedGrids[$band][$grid])) {
                        $confirmedGrids[$band][$grid] = true;
                    }
                }
            }
        }

        // Process col_vucc_grids data
        if (!empty($combinedData['vucc_grids'])) {
            foreach ($combinedData['vucc_grids'] as $row) {
                $grids = explode(",", $row['COL_VUCC_GRIDS']);
                $band = $row['COL_BAND'];

                // Skip if this band is not in our requested bands list
                if (!isset($validBands[$band])) {
                    continue;
                }

                foreach ($grids as $key) {
                    $grid_four = strtoupper(substr(trim($key), 0, 4));

                    // Always add to worked
                    $totalGridWorked[$grid_four] = true;
                    if (!isset($workedGrids[$band][$grid_four])) {
                        $workedGrids[$band][$grid_four] = true;
                    }

                    // Add to confirmed if flagged
                    if ($row['confirmed']) {
                        $totalGridConfirmed[$grid_four] = true;
                        if (!isset($confirmedGrids[$band][$grid_four])) {
                            $confirmedGrids[$band][$grid_four] = true;
                        }
                    }
                }
            }
        }

		 // Process col_gridsquare data
        if (!empty($combinedData2['gridsquare'])) {
            foreach ($combinedData2['gridsquare'] as $row) {
                $grid = $row['gridsquare'];
                $band = $row['COL_BAND'];

                // Skip if this band is not in our requested bands list
                if (!isset($validBands[$band])) {
                    continue;
                }

                // Always add to worked
                $totalGridWorked[$grid] = true;
                if (!isset($workedGrids[$band][$grid])) {
                    $workedGrids[$band][$grid] = true;
                }

                // Add to confirmed if flagged
                if ($row['confirmed']) {
                    $totalGridConfirmed[$grid] = true;
                    if (!isset($confirmedGrids[$band][$grid])) {
                        $confirmedGrids[$band][$grid] = true;
                    }
                }
            }
        }

        // Process col_vucc_grids data
        if (!empty($combinedData2['vucc_grids'])) {
            foreach ($combinedData2['vucc_grids'] as $row) {
                $grids = explode(",", $row['COL_VUCC_GRIDS']);
                $band = $row['COL_BAND'];

                // Skip if this band is not in our requested bands list
                if (!isset($validBands[$band])) {
                    continue;
                }

                foreach ($grids as $key) {
                    $grid_four = strtoupper(substr(trim($key), 0, 4));

                    // Always add to worked
                    $totalGridWorked[$grid_four] = true;
                    if (!isset($workedGrids[$band][$grid_four])) {
                        $workedGrids[$band][$grid_four] = true;
                    }

                    // Add to confirmed if flagged
                    if ($row['confirmed']) {
                        $totalGridConfirmed[$grid_four] = true;
                        if (!isset($confirmedGrids[$band][$grid_four])) {
                            $confirmedGrids[$band][$grid_four] = true;
                        }
                    }
                }
            }
        }


        // Build the result array with counts per band
        $vuccArray = [];
        foreach ($data['worked_bands'] as $band) {
            $vuccArray[$band]['worked'] = isset($workedGrids[$band]) ? count($workedGrids[$band]) : 0;
            $vuccArray[$band]['confirmed'] = isset($confirmedGrids[$band]) ? count($confirmedGrids[$band]) : 0;
        }

        $vuccArray['All']['worked'] = count($totalGridWorked);
        $vuccArray['All']['confirmed'] = count($totalGridConfirmed);

        if ($vuccArray['All']['worked'] == 0) {
            return null;
        }

        return $vuccArray;
    }

	/*
     * Makes a list of all gridsquares on chosen band with info about lotw and qsl
     * Optimized to fetch all callsigns in a single query instead of one per grid
     */
    function vucc_details($band, $type) {
        // Get combined data for the specific band
        $bandData = $this->get_vucc_band_data($band);

        if (empty($bandData['gridsquare']) && empty($bandData['vucc_grids'])) {
            return 0;
        }

        $vuccBand = [];

        // Process col_gridsquare data
        foreach ($bandData['gridsquare'] as $row) {
            $grid = $row['gridsquare'];
            $qsl = $row['qsl_confirmed'] ? 'Y' : '';
            $lotw = $row['lotw_confirmed'] ? 'Y' : '';
            $confirmed = $row['confirmed'];

            // Filter based on type
            if ($type == 'worked' && $confirmed) {
                continue; // Skip confirmed grids when showing only worked
            }
            if ($type == 'confirmed' && !$confirmed) {
                continue; // Skip worked grids when showing only confirmed
            }

            if (!isset($vuccBand[$grid])) {
                $vuccBand[$grid]['qsl'] = $qsl;
                $vuccBand[$grid]['lotw'] = $lotw;
            } else {
                // Update confirmation status if already exists
                if ($qsl) $vuccBand[$grid]['qsl'] = $qsl;
                if ($lotw) $vuccBand[$grid]['lotw'] = $lotw;
            }
        }

        // Process col_vucc_grids data
        foreach ($bandData['vucc_grids'] as $row) {
            $grids = explode(",", $row['COL_VUCC_GRIDS']);
            $qsl = $row['qsl_confirmed'] ? 'Y' : '';
            $lotw = $row['lotw_confirmed'] ? 'Y' : '';
            $confirmed = $row['confirmed'];

            foreach ($grids as $key) {
                $grid_four = strtoupper(substr(trim($key), 0, 4));

                // Filter based on type
                if ($type == 'worked' && $confirmed) {
                    continue; // Skip confirmed grids when showing only worked
                }
                if ($type == 'confirmed' && !$confirmed) {
                    continue; // Skip worked grids when showing only confirmed
                }

                if (!isset($vuccBand[$grid_four])) {
                    $vuccBand[$grid_four]['qsl'] = $qsl;
                    $vuccBand[$grid_four]['lotw'] = $lotw;
                } else {
                    // Update confirmation status if already exists
                    if ($qsl) $vuccBand[$grid_four]['qsl'] = $qsl;
                    if ($lotw) $vuccBand[$grid_four]['lotw'] = $lotw;
                }
            }
        }

        // Get all callsigns for all grids in a SINGLE query
        $gridCallsigns = $this->get_grid_callsigns_batch(array_keys($vuccBand), $band);

        // Add callsign details for each grid from the batched result
        foreach ($vuccBand as $grid => $data) {
            $callsignlist = '';
            if (isset($gridCallsigns[$grid])) {
                foreach ($gridCallsigns[$grid] as $call) {
                    $callsignlist .= $call . '<br/>';
                }
            }
            $vuccBand[$grid]['call'] = $callsignlist;
        }

        if (!isset($vuccBand)) {
            return 0;
        } else {
            ksort($vuccBand);
            return $vuccBand;
        }
    }

    /*
     * Fetches callsigns for multiple grids in a single query
     * Returns array indexed by 4-character grid with list of callsigns
     */
    private function get_grid_callsigns_batch($grids, $band) {
        if (empty($grids) || !$this->logbooks_locations_array) {
            return [];
        }

		$location_list = "'" . implode("','", $this->logbooks_locations_array) . "'";
		$bindings = array();

        // Build band condition
        if ($band == 'SAT') {
            $bandCondition = " and COL_PROP_MODE = 'SAT'";
        } else {
            $bandCondition = " and COL_PROP_MODE != 'SAT' and COL_BAND = ?";
            $bindings[] = $band;
        }

        // Fetch all QSOs for this band - we'll filter by grids in PHP
        // This is much more efficient than one query per grid
        $sql = "SELECT COL_CALL, COL_GRIDSQUARE, COL_VUCC_GRIDS
            FROM " . $this->config->item('table_name') . "
            WHERE station_id IN (" . $location_list . ")
                AND (COL_GRIDSQUARE <> '' OR COL_VUCC_GRIDS <> '')"
            . $bandCondition;

        $query = $this->db->query($sql, $bindings);
        $result = $query->result_array();

        // Group callsigns by grid in PHP
        $gridCallsigns = [];
        $gridsLookup = array_flip($grids); // For O(1) lookups

        foreach ($result as $row) {
            // Process col_gridsquare
            if (!empty($row['COL_GRIDSQUARE'])) {
                $grid_four = strtoupper(substr($row['COL_GRIDSQUARE'], 0, 4));
                if (isset($gridsLookup[$grid_four])) {
                    if (!isset($gridCallsigns[$grid_four])) {
                        $gridCallsigns[$grid_four] = [];
                    }
                    // Avoid duplicate callsigns for the same grid
                    if (!in_array($row['COL_CALL'], $gridCallsigns[$grid_four])) {
                        $gridCallsigns[$grid_four][] = $row['COL_CALL'];
                    }
                }
            }

            // Process col_vucc_grids (comma-separated list)
            if (!empty($row['COL_VUCC_GRIDS'])) {
                $vuccGrids = explode(",", $row['COL_VUCC_GRIDS']);
                foreach ($vuccGrids as $vuccGrid) {
                    $grid_four = strtoupper(substr(trim($vuccGrid), 0, 4));
                    if (isset($gridsLookup[$grid_four])) {
                        if (!isset($gridCallsigns[$grid_four])) {
                            $gridCallsigns[$grid_four] = [];
                        }
                        // Avoid duplicate callsigns for the same grid
                        if (!in_array($row['COL_CALL'], $gridCallsigns[$grid_four])) {
                            $gridCallsigns[$grid_four][] = $row['COL_CALL'];
                        }
                    }
                }
            }
        }

        return $gridCallsigns;
    }

    /*
     * Fetches VUCC data for a specific band with QSL/LoTW confirmation details
     * Returns data in a single query per band
     */
    private function get_vucc_band_data($band) {
        if (!$this->logbooks_locations_array) {
            return ['gridsquare' => [], 'vucc_grids' => []];
        }

        $results = ['gridsquare' => [], 'vucc_grids' => []];

		$location_list = "'" . implode("','", $this->logbooks_locations_array) . "'";

		$bindings1 = array();

        if ($band == 'SAT') {
            $bandCondition1 = " and log.COL_PROP_MODE = 'SAT'";
        } else {
            $bandCondition1 = " and log.COL_PROP_MODE != 'SAT' and log.COL_BAND = ?";
            $bindings1[] = $band;
        }

        $sql1 = "SELECT
            DISTINCT UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4)) as gridsquare,
            MAX(CASE WHEN COL_QSL_RCVD='Y' THEN 1 ELSE 0 END) as qsl_confirmed,
            MAX(CASE WHEN COL_LOTW_QSL_RCVD='Y' THEN 1 ELSE 0 END) as lotw_confirmed,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . " log
            WHERE log.station_id IN (" . $location_list . ")
                AND log.COL_GRIDSQUARE <> ''"
            . $bandCondition1 . "
            GROUP BY UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4))";

        $query1 = $this->db->query($sql1, $bindings1);
        if ($query1->num_rows() > 0) {
            $results['gridsquare'] = $query1->result_array();
        }

        if ($band == 'SAT') {
            $bandCondition2 = " and COL_PROP_MODE = ?";
            $bindings2[] = $band;
        } else {
            $bandCondition2 = " and COL_PROP_MODE != ? and COL_BAND = ?";
            $bindings2[] = 'SAT';
            $bindings2[] = $band;
        }

        $sql2 = "SELECT
            DISTINCT COL_VUCC_GRIDS,
            MAX(CASE WHEN COL_QSL_RCVD='Y' THEN 1 ELSE 0 END) as qsl_confirmed,
            MAX(CASE WHEN COL_LOTW_QSL_RCVD='Y' THEN 1 ELSE 0 END) as lotw_confirmed,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . "
            WHERE station_id IN (" . $location_list . ")
                AND COL_VUCC_GRIDS <> ''"
            . $bandCondition2 . "
            GROUP BY COL_VUCC_GRIDS";

        $query2 = $this->db->query($sql2, $bindings2);
        if ($query2->num_rows() > 0) {
            $results['vucc_grids'] = $query2->result_array();
        }

        return $results;
    }

    /*
     * Fetches VUCC data for ALL bands in 2 queries (optimized)
     * Similar approach to CQ model's getCqZoneData()
     * Returns data with band information included for processing
     */
    private function get_vucc_combined_data_all_bands() {
        if (!$this->logbooks_locations_array) {
            return ['gridsquare' => [], 'vucc_grids' => []];
        }

        $results = ['gridsquare' => [], 'vucc_grids' => []];

        // Query 1: Get col_gridsquare data for ALL bands with worked/confirmed status
        // GROUP BY both gridsquare and band to get per-band statistics
		$location_list = "'" . implode("','", $this->logbooks_locations_array) . "'";

        $sql1 = "SELECT
            DISTINCT UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4)) as gridsquare,
            COL_BAND,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . " log
            WHERE log.station_id IN (" . $location_list . ")
                AND log.COL_GRIDSQUARE <> ''
                AND log.COL_PROP_MODE != 'SAT'
            GROUP BY UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4)), COL_BAND";

        $query1 = $this->db->query($sql1);
        if ($query1->num_rows() > 0) {
            $results['gridsquare'] = $query1->result_array();
        }

        // Query 2: Get col_vucc_grids data for ALL bands with worked/confirmed status

        $sql2 = "SELECT
            DISTINCT COL_VUCC_GRIDS,
            COL_BAND,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . "
            WHERE station_id IN (" . $location_list . ")
                AND COL_VUCC_GRIDS <> ''
                AND COL_PROP_MODE != 'SAT'
            GROUP BY COL_VUCC_GRIDS, COL_BAND";

        $query2 = $this->db->query($sql2);
        if ($query2->num_rows() > 0) {
            $results['vucc_grids'] = $query2->result_array();
        }

        return $results;
    }

	/*
     * Fetches VUCC data for ALL bands in 2 queries (optimized)
     * Similar approach to CQ model's getCqZoneData()
     * Returns data with band information included for processing
     */
    private function get_vucc_combined_data_sat() {
        if (!$this->logbooks_locations_array) {
            return ['gridsquare' => [], 'vucc_grids' => []];
        }

        $results = ['gridsquare' => [], 'vucc_grids' => []];

        // Query 1: Get col_gridsquare data for ALL bands with worked/confirmed status
        // GROUP BY both gridsquare and band to get per-band statistics
		$location_list = "'" . implode("','", $this->logbooks_locations_array) . "'";

        $sql1 = "SELECT
            DISTINCT UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4)) as gridsquare,
            COL_PROP_MODE as COL_BAND,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . " log
            WHERE log.station_id IN (" . $location_list . ")
                AND log.COL_GRIDSQUARE <> ''
                AND log.COL_PROP_MODE = 'SAT'
            GROUP BY UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4)), COL_PROP_MODE";

        $query1 = $this->db->query($sql1);
        if ($query1->num_rows() > 0) {
            $results['gridsquare'] = $query1->result_array();
        }

        // Query 2: Get col_vucc_grids data for ALL bands with worked/confirmed status

        $sql2 = "SELECT
            DISTINCT COL_VUCC_GRIDS,
            COL_PROP_MODE as COL_BAND,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . "
            WHERE station_id IN (" . $location_list . ")
                AND COL_VUCC_GRIDS <> ''
                AND COL_PROP_MODE = 'SAT'
            GROUP BY COL_VUCC_GRIDS, COL_PROP_MODE";

        $query2 = $this->db->query($sql2);
        if ($query2->num_rows() > 0) {
            $results['vucc_grids'] = $query2->result_array();
        }

        return $results;
    }

	/*
    * Builds the array to display worked/confirmed vucc on dashboard page
    */
    function fetchVuccSummary($band = 'All') {
        // Use associative arrays for O(1) lookups instead of O(n) in_array()
        $totalGridWorked = [];
        $totalGridConfirmed = [];

        // Get combined data (2 queries instead of 4)
        $data = $this->get_vucc_combined_data($band);

        // Process col_gridsquare data
        if (!empty($data['gridsquare'])) {
            foreach ($data['gridsquare'] as $row) {
                $grid = $row['gridsquare'];
                // Always add to worked
                $totalGridWorked[$grid] = true;
                // Add to confirmed if flagged
                if ($row['confirmed']) {
                    $totalGridConfirmed[$grid] = true;
                }
            }
        }

        // Process col_vucc_grids data
        if (!empty($data['vucc_grids'])) {
            foreach ($data['vucc_grids'] as $row) {
                $grids = explode(",", $row['COL_VUCC_GRIDS']);
                foreach ($grids as $key) {
                    $grid_four = strtoupper(substr(trim($key), 0, 4));
                    // Always add to worked
                    $totalGridWorked[$grid_four] = true;
                    // Add to confirmed if flagged
                    if ($row['confirmed']) {
                        $totalGridConfirmed[$grid_four] = true;
                    }
                }
            }
        }

        $vuccArray[$band]['worked'] = count($totalGridWorked);
        $vuccArray[$band]['confirmed'] = count($totalGridConfirmed);

        return $vuccArray;
    }

	private function get_vucc_combined_data($band = 'All') {
        if (!$this->logbooks_locations_array) {
            return ['gridsquare' => [], 'vucc_grids' => []];
        }

        $results = ['gridsquare' => [], 'vucc_grids' => []];

        $location_list = "'" . implode("','", $this->logbooks_locations_array) . "'";

        // Query 1: Get col_gridsquare data with worked/confirmed status
        $bandCondition1 = '';
		$bindings1 = array();

        if ($band != 'All') {
            if ($band == 'SAT') {
                $bandCondition1 = " and log.COL_PROP_MODE = 'SAT'";
            } else {
                $bandCondition1 = " and log.COL_PROP_MODE != 'SAT' and log.COL_BAND = ?";
                $bindings1[] = $band;
            }
        } else {
            $bandCondition1 = " and log.COL_PROP_MODE != 'SAT'";
        }

        $sql1 = "SELECT
            DISTINCT UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4)) as gridsquare,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . " log
            INNER JOIN bands b ON (b.band = log.COL_BAND)
            WHERE log.station_id IN (" . $location_list . ")
                AND log.COL_GRIDSQUARE <> ''
                AND b.bandgroup IN ('vhf','uhf','shf','sat')"
            . $bandCondition1 . "
            GROUP BY UPPER(SUBSTRING(COL_GRIDSQUARE, 1, 4))";

        $query1 = $this->db->query($sql1, $bindings1);
        if ($query1->num_rows() > 0) {
            $results['gridsquare'] = $query1->result_array();
        }

        // Query 2: Get col_vucc_grids data with worked/confirmed status
        // Note: col_vucc_grids has NO band filter when band='All' (includes SAT)
        $bandCondition2 = '';

		$bindings2 = array();

        if ($band != 'All') {
            if ($band == 'SAT') {
                $bandCondition2 = " and COL_PROP_MODE = 'SAT'";
            } else {
                $bandCondition2 = " and COL_PROP_MODE != 'SAT' and COL_BAND = ?";
                $bindings2[] = $band;
            }
        }
        // When band='All', NO band filter is added (includes all prop_mode including SAT)

        $sql2 = "SELECT
            DISTINCT COL_VUCC_GRIDS,
            MAX(CASE WHEN (COL_QSL_RCVD='Y' OR COL_LOTW_QSL_RCVD='Y') THEN 1 ELSE 0 END) as confirmed
            FROM " . $this->config->item('table_name') . "
            WHERE station_id IN (" . $location_list . ")
                AND COL_VUCC_GRIDS <> ''"
            . $bandCondition2 . "
            GROUP BY COL_VUCC_GRIDS";

        $query2 = $this->db->query($sql2, $bindings2);
        if ($query2->num_rows() > 0) {
            $results['vucc_grids'] = $query2->result_array();
        }

        return $results;
    }

}
?>
