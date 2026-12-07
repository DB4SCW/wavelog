<?php

defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_fix_itu_zones extends CI_Migration {

	public function up() {
		$this->dbtry("UPDATE dxcc_master set ITUZone = 22 where CountryCode = 15 and Latitude > 60 and Latitude < 80 and Longitude > 90 and Longitude < 110; -- UA9");
		$this->dbtry("UPDATE dxcc_master set ITUZone = 20 where CountryCode = 15 and Latitude > 60 and Latitude < 80 and Longitude > 50 and Longitude < 75; -- UA9");
		$this->dbtry("UPDATE dxcc_master set ITUZone = 20 where CountryCode = 54 and Latitude > 60 and Latitude < 80 and Longitude > 50 and ITUZone <> ''; -- UA");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '33' where CountryCode = 318 and Latitude > 44; -- BY");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '29' where CountryCode = 54 and Location = 'St. Petersburg <Pri:SP>'; -- UA");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '29' where CountryCode = 130 and Longitude = 49; -- un");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '61' where CountryCode = 48; -- t32");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '48' where CountryCode = 521; -- st0");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '48' where CountryCode = 466; -- st");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '4' where CountryCode = 1 and Location = 'Ontario <Pri:ON>';");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '75', CQZone = '1' where CountryCode = 1 and Location = 'Nunavut <Pri:NU>';");
		$this->dbtry("UPDATE dxcc_master set ITUZone = '75' where CountryCode = 1 and Location = 'Northwest Territory <Pri:NT>';");
		$this->dbtry("DELETE from dxcc_master where CountryCode = 6;");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('KL7', 'K', 'KL7', 1, 6, 'KL#,NL#,WL#,AL#', 'Alaska', 'Alaska', 'NA', '1', '1', NULL, 9.0, 65.0, -151.0, NULL, NULL);");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('KL7', 'K', 'KL7', 1, 6, 'KL#,NL#,WL#,AL#', 'Alaska', 'Alaska', 'NA', '1', '2', NULL, 9.0, 65.0, -151.0, NULL, NULL);");
		$this->dbtry("DELETE from dxcc_master where CountryCode = 363;");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('JT', 'JT', 'JT', 1, 363, 'JT,JU,JV', 'Mongolia', 'Mongolia', 'AS', '23', '32', NULL, -8.0, 47.8, 107.0, NULL, NULL);");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('JT', 'JT', 'JT', 1, 363, 'JT,JU,JV', 'Mongolia', 'Mongolia', 'AS', '23', '33', NULL, -8.0, 47.8, 107.0, NULL, NULL);");
		$this->dbtry("DELETE from dxcc_master where CountryCode = 237;");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('OX', 'OX', 'OX', 1, 237, 'OX,XP', 'Greenland', 'Greenland', 'NA', '40', '5', NULL, 3.0, 64.1917, -51.6778, NULL, NULL);");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('OX', 'OX', 'OX', 1, 237, 'OX,XP', 'Greenland', 'Greenland', 'NA', '40', '75', NULL, 3.0, 64.1917, -51.6778, NULL, NULL);");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('UA0', 'UA0', 'UA', 25, 15, 'R?0,U!0,R0,U0', 'Asiatic Russia', '', 'AS', '18', '21', NULL, -8.0, 61.0, 76.0, NULL, NULL);");
		$this->dbtry("INSERT INTO dxcc_master (DXCCPrefix, DXCCSearch, DXCCMap, DXCCSort, CountryCode, PrefixList, DXCCName, Location, Continent, CQZone, ITUZone, IOTA, TimeZone, Latitude, Longitude, StartDate, EndDate) VALUES('UA0', 'UA0', 'UA', 25, 15, 'R?8,U!8,R8,U8', 'Asiatic Russia', '', 'AS', '16', '19', NULL, -4.0, 70.0, 49.0, NULL, NULL);");
	}

	public function down() {

	}
	function dbtry($what) {
		try {
			$this->db->query($what);
		} catch (Exception $e) {
			log_message("error", "Something gone wrong while altering FKs: ".$e." // Executing: ".$this->db->last_query());
		}
	}
}
