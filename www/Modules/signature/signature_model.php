<?php

// no direct access
defined('EMONCMS_EXEC') or die('Restricted access');

class Signature
{
    private $mysqli;

    public function __construct($mysqli) {
        $this->mysqli = $mysqli;
    }

    /*
     * Get the episodes of a system, ordered by time
     * @param int $system_id
     * @param int|null $start unix time: only episodes with start_time >= start
     * @param int|null $end   unix time: only episodes with start_time < end
     * @return array
     */
    public function get_episodes($system_id, $start = null, $end = null) {
        $sql = "SELECT * FROM signature_episodes WHERE system_id = ?";
        $types = "i";
        $params = array((int) $system_id);
        if ($start !== null) {
            $sql .= " AND start_time >= ?";
            $types .= "i";
            $params[] = (int) $start;
        }
        if ($end !== null) {
            $sql .= " AND start_time < ?";
            $types .= "i";
            $params[] = (int) $end;
        }
        $sql .= " ORDER BY start_time";

        $stmt = $this->mysqli->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        $episodes = array();
        while ($row = $result->fetch_object()) {
            $episodes[] = $row;
        }
        $stmt->close();
        return $episodes;
    }

    /*
     * Get a list of system ids with a count of signatures (episodes) for each,
     * limited to the systems the user may read: shared and published ones,
     * the user's own, or every system for an admin.
     * @param int $userid 0 when not logged in
     * @param bool $is_admin
     * @return array of objects with system_id and count
     */
    public function get_system_counts($userid, $is_admin) {
        if ($is_admin) {
            $stmt = $this->mysqli->prepare(
                "SELECT system_id, COUNT(*) AS count FROM signature_episodes
                 GROUP BY system_id ORDER BY system_id");
        } else {
            $stmt = $this->mysqli->prepare(
                "SELECT e.system_id, COUNT(*) AS count FROM signature_episodes e
                 JOIN system_meta m ON m.id = e.system_id
                 WHERE (m.share = 1 AND m.published = 1) OR (m.userid = ? AND ? > 0)
                 GROUP BY e.system_id ORDER BY e.system_id");
            $userid = (int) $userid;
            $stmt->bind_param("ii", $userid, $userid);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $systems = array();
        while ($row = $result->fetch_object()) {
            $row->system_id = (int) $row->system_id;
            $row->count = (int) $row->count;
            $systems[] = $row;
        }
        $stmt->close();
        return $systems;
    }
}
