<?php
defined('EMONCMS_EXEC') or die('Restricted access');

class Installer
{
    private $mysqli;
    private $default_color = "#cccccc"; // Default color for installers without a logo
    private $fetch_log = array(); // What each logo fetch attempt returned, for error messages

    /**
     * What the last fetch_installer_logo() call tried, one line per request.
     *
     * @return string
     */
    public function get_fetch_log()
    {
        return implode("\n", $this->fetch_log);
    }

    public function __construct($mysqli)
    {
        $this->mysqli = $mysqli;
    }

    /**
     * Get list of all installers from the database
     * 
     * @return array Array of installer objects
     */
    public function get_list($include_system_count = false)
    {
        // Get installer system count from system_meta
        if ($include_system_count) {
            $installer_systems = $this->get_system_count();
        } else {
            $installer_systems = [];
        }

        // Example implementation, replace with actual logic
        $result = $this->mysqli->query("SELECT * FROM installer");
        $installers = [];
        while ($row = $result->fetch_object()) {
            // Add system count from system_meta
            $row->systems = 0; 
            $row->mid_systems = 0; // Initialize mid systems count
            $name = trim((string) $row->name);
            if (isset($installer_systems[$name])) {
                $row->systems = $installer_systems[$name]['all'] ?? 0;
                $row->mid_systems = $installer_systems[$name]['mid'] ?? 0;
            }

            $installers[] = $row;
        }
        return $installers;
    }

    /**
     * Get list of installers and installer count from system_meta
     * 
     * @return array Array of installer names and their system counts
     */
    public function get_system_count()
    {
        $result = $this->mysqli->query("SELECT installer_name,mid_metering FROM system_meta WHERE published = '1' AND share = '1'");
        $installer_systems = [];
        while ($row = $result->fetch_object()) {
            // Skip systems with no installer: previously these were counted
            // against whichever installer the row before them had
            $installer_name = trim((string) $row->installer_name);
            if ($installer_name === '') {
                continue;
            }
            if (!isset($installer_systems[$installer_name])) {
                $installer_systems[$installer_name] = array(
                    'all' => 0, // Total systems
                    'mid' => 0 // Mid metering systems
                );
            }
            $installer_systems[$installer_name]['all']++;
            if ($row->mid_metering == '1') {
                $installer_systems[$installer_name]['mid']++;
            }
        }
        return $installer_systems;
    }

    /**
     * Populate the installer table with data from system_meta
     * Extracts installer information and calculates system counts
     * 
     * @return array Array of processed installer data
     */
    public function unmatched()
    {
        // Load all systems from system_meta
        $result = $this->mysqli->query("SELECT * FROM system_meta WHERE published = '1' AND share = '1'");
        $installers = [];

        while ($row = $result->fetch_object()) {
            $installer_name = trim((string) $row->installer_name);
            if ($installer_name === '') {
                continue;
            }
            if (!isset($installers[$installer_name])) {


                $color = $this->default_color;
                // get dominant color from logo if available
                if (!empty($row->installer_logo)) {
                    $logo_path = 'theme/img/installers/' . $row->installer_logo;
                    if (file_exists($logo_path)) {
                        $color = $this->get_dominant_color($logo_path);
                    }
                }

                $installers[$installer_name] = [
                    'name' => $installer_name,
                    'url' => $row->installer_url ?? '',
                    'logo' => $row->installer_logo ?? '',
                    'color' => $color,
                    'systems' => 0,
                    'mid_systems' => 0
                ];
            }
            $installers[$installer_name]['systems']++;
            if ($row->mid_metering == '1') {
                $installers[$installer_name]['mid_systems']++;
            }
        }

        // Registered installers, for suggesting likely matches
        $registered = [];
        $result = $this->mysqli->query("SELECT id, name, url FROM installer");
        while ($row = $result->fetch_object()) {
            $registered[] = $row;
        }

        // Find unmatched installers
        $unmatched_installers = [];
        foreach ($installers as $installer) {
            if (!$this->exists_by_name($installer['name'])) {
                $installer['suggestions'] = $this->suggest_matches($installer['name'], $installer['url'], $registered);
                $unmatched_installers[] = $installer;
            }
        }

        return $unmatched_installers;
    }

    /**
     * Reduce an installer name to a form where spelling variants compare equal:
     * lower case, "&" as "and", punctuation removed, company suffixes dropped.
     */
    private function normalise_name($name)
    {
        $name = strtolower(trim((string) $name));
        $name = str_replace('&', ' and ', $name);
        $name = preg_replace('/[^a-z0-9 ]/', ' ', $name);
        $name = preg_replace('/\b(ltd|limited|plc|llp|uk|co|company|the)\b/', ' ', $name);
        return trim(preg_replace('/\s+/', ' ', $name));
    }

    /**
     * Normalised name with trade words removed, leaving the part that identifies the company
     */
    private function core_name($norm)
    {
        $core = preg_replace('/\b(and|heating|heat|pumps?|plumbing|plumbers?|renewables?|renewable|energy|services?|solutions?|systems?|eco|green|gas|install(ation|er)?s?|engineering)\b/', ' ', $norm);
        return trim(preg_replace('/\s+/', ' ', $core));
    }

    /**
     * Website host without "www.", used as a second way to match installers
     */
    private function url_host($url)
    {
        $host = parse_url(trim((string) $url), PHP_URL_HOST);
        if (!$host) return '';
        return preg_replace('/^www\./', '', strtolower($host));
    }

    /**
     * Registered installers that are likely the same company as an unmatched name.
     * Matches on normalised name, same website, or close spelling. Best first, at most 3.
     */
    private function suggest_matches($name, $url, $registered)
    {
        $norm = $this->normalise_name($name);
        $core = $this->core_name($norm);
        $host = $this->url_host($url);
        $matches = [];

        foreach ($registered as $installer) {
            $reg_norm = $this->normalise_name($installer->name);
            $reg_host = $this->url_host($installer->url);
            $score = 0;
            $reason = '';

            if ($norm !== '' && $norm === $reg_norm) {
                $score = 100;
                $reason = 'same name';
            } else if ($host !== '' && $host === $reg_host) {
                $score = 90;
                $reason = 'same website';
            } else if ($core !== '' && ($reg_core = $this->core_name($reg_norm)) !== '') {
                // Compare only the distinctive words, so "X Renewables" does not match "Y Renewables"
                similar_text($core, $reg_core, $percent);
                $shorter = min(strlen($core), strlen($reg_core));
                $contains = $shorter >= 5 && (strpos($core, $reg_core) !== false || strpos($reg_core, $core) !== false);
                if ($contains) {
                    $score = 80;
                    $reason = 'name contains';
                } else if ($percent >= 80) {
                    $score = (int) round($percent) - 20;
                    $reason = 'similar name';
                }
            }

            if ($score > 0) {
                $matches[] = ['id' => (int) $installer->id, 'name' => $installer->name, 'score' => $score, 'reason' => $reason];
            }
        }

        usort($matches, function ($a, $b) { return $b['score'] - $a['score']; });
        return array_slice($matches, 0, 3);
    }

    /**
     * Rename every system whose installer name is $from to a registered installer's name.
     * Each change is written to system_meta_changes so it can be traced.
     *
     * @param string $from The installer name as entered on the systems
     * @param int $to_id ID of the registered installer to merge into
     * @param int $userid Admin making the change, for the change log
     */
    public function merge($from, $to_id, $userid)
    {
        if (!is_string($from)) {
            return array('success' => false, 'message' => 'Installer name to merge is required');
        }
        $from = trim($from);
        $to_id = (int) $to_id;
        if ($from === '') {
            return array('success' => false, 'message' => 'Installer name to merge is required');
        }

        $stmt = $this->mysqli->prepare("SELECT name FROM installer WHERE id = ?");
        $stmt->bind_param("i", $to_id);
        $stmt->execute();
        $stmt->bind_result($to_name);
        $found = $stmt->fetch();
        $stmt->close();
        if (!$found) {
            return array('success' => false, 'message' => 'Registered installer not found');
        }

        // The system list inserts installer_name into HTML as link text without escaping,
        // relying on the character filter applied when owners save the field. Registered
        // names are not filtered on add/edit, so refuse one that could open markup.
        if (preg_match('/[<>]/', $to_name)) {
            return array('success' => false, 'message' => 'Registered name contains < or >; edit it first');
        }

        // Systems carrying this exact name (any publish state, so the variant goes away everywhere)
        $stmt = $this->mysqli->prepare("SELECT id, installer_name FROM system_meta WHERE TRIM(installer_name) = ?");
        $stmt->bind_param("s", $from);
        $stmt->execute();
        $result = $stmt->get_result();
        $systems = [];
        while ($row = $result->fetch_object()) {
            $systems[] = $row;
        }
        $stmt->close();

        $timestamp = time();
        $update = $this->mysqli->prepare("UPDATE system_meta SET installer_name = ? WHERE id = ?");
        $log = $this->mysqli->prepare("INSERT INTO system_meta_changes (timestamp,systemid,userid,field,old_value,new_value) VALUES (?,?,?,'installer_name',?,?)");
        foreach ($systems as $system) {
            $systemid = (int) $system->id;
            $update->bind_param("si", $to_name, $systemid);
            $update->execute();
            $log->bind_param("iiiss", $timestamp, $systemid, $userid, $system->installer_name, $to_name);
            $log->execute();
        }
        $update->close();
        $log->close();

        // The renamed systems should show the registered installer's logo
        $stmt = $this->mysqli->prepare("SELECT logo FROM installer WHERE id = ?");
        $stmt->bind_param("i", $to_id);
        $stmt->execute();
        $stmt->bind_result($to_logo);
        $stmt->fetch();
        $stmt->close();
        $this->sync_system_logos($to_name, $to_logo);

        return array('success' => true, 'updated' => count($systems), 'message' => count($systems) . " systems renamed to $to_name");
    }

    /**
     * Copy an installer's logo to the systems that name it. The system list
     * shows system_meta.installer_logo, not the installer table, so without
     * this a new logo only appeared after load_installer_logos.php was run.
     *
     * @param string $name The installer name, as on the systems
     * @param string $logo The logo filename
     * @return int The number of systems updated
     */
    private function sync_system_logos($name, $logo)
    {
        $name = trim((string) $name);
        $logo = (string) $logo;
        if ($name === '' || $logo === '') {
            return 0;
        }
        $stmt = $this->mysqli->prepare("UPDATE system_meta SET installer_logo = ? WHERE TRIM(installer_name) = ?");
        $stmt->bind_param("ss", $logo, $name);
        $stmt->execute();
        $updated = $stmt->affected_rows;
        $stmt->close();
        return $updated;
    }

    /**
     * Check if an installer exists by name
     * 
     * @param string $name The installer name to check
     * @param int|null $exclude_id Optional ID to exclude from the check (for updates)
     * @return bool True if installer exists, false otherwise
     */
    private function exists_by_name($name, $exclude_id = null)
    {
        if ($exclude_id !== null) {
            $stmt = $this->mysqli->prepare("SELECT COUNT(*) FROM installer WHERE name = ? AND id != ?");
            $stmt->bind_param("si", $name, $exclude_id);
        } else {
            $stmt = $this->mysqli->prepare("SELECT COUNT(*) FROM installer WHERE name = ?");
            $stmt->bind_param("s", $name);
        }
        
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        
        return $count > 0;
    }

    /**
     * Check if an installer exists by ID
     * 
     * @param int $id The installer ID to check
     * @return bool True if installer exists, false otherwise
     */
    private function exists_by_id($id)
    {
        $stmt = $this->mysqli->prepare("SELECT COUNT(*) FROM installer WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        
        return $count > 0;
    }

    /**
     * Add a new installer to the database
     * 
     * @param string $name The installer name
     * @param string $url The installer URL (optional)
     * @param string $logo The installer logo filename (optional)
     * @return bool True if successful, false if installer already exists or insert failed
     */
    public function add($name, $url = '', $color = '')
    {
        // Validate inputs
        $name = trim($name);
        $url = trim($url);
        $color = trim($color);

        // Default color if not provided
        if (empty($color)) {
            $color = $this->default_color;
        }

        // Name should not be empty
        if (empty($name)) {
            return array('success' => false, 'message' => 'Installer name required');
        }

        if ($this->exists_by_name($name)) {
            return array('success' => false, 'message' => 'Installer already exists with this name');
        }

        // Fetch the logo from URL if provided
        $image = $this->fetch_installer_logo($url);
        if ($image === false) {
            return array('success' => false, 'message' => "Failed to load logo from URL\n\n" . $this->get_fetch_log());
        }
        if (@file_put_contents("theme/img/installers/".$image['filename'], $image['data']) === false) {
            return array('success' => false, 'message' => 'Logo fetched but could not be saved: theme/img/installers/ is not writable by the web server');
        }
        $logo = $image['filename'];

        $stmt = $this->mysqli->prepare("INSERT INTO installer (name, url, logo, color) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $url, $logo, $color);
        $result = $stmt->execute();
        $stmt->close();

        $this->sync_system_logos($name, $logo);

        return array('success' => true, 'message' => 'Installer added successfully');
    }

    /**
     * Edit an existing installer in the database
     * 
     * @param int $id The installer ID to update
     * @param string $name The new installer name
     * @param string $url The new installer URL (optional)
     * @param string $logo The new installer logo filename (optional)
     * @return bool True if successful, false if installer doesn't exist, name conflict, or update failed
     */
    public function edit($id, $name, $url = '', $color = '')
    {
        $id = (int) $id;

        // Validate inputs
        $name = trim($name);
        $url = trim($url);
        $color = trim($color);

        // Default color if not provided
        if (empty($color)) {
            $color = $this->default_color;
        }
        
        // ID and name should not be empty
        if ($id <= 0 || empty($name)) {
            return array('success' => false, 'message' => 'ID and name are required');
        }

        if (!$this->exists_by_id($id)) {
            return array('success' => false, 'message' => 'Installer not found');
        }

        if ($this->exists_by_name($name, $id)) {
            return array('success' => false, 'message' => 'Installer already exists with this name');
        }

        // Fetch the logo from URL if provided
        $image = $this->fetch_installer_logo($url);
        if ($image === false) {
            return array('success' => false, 'message' => "Failed to load logo from URL\n\n" . $this->get_fetch_log());
        }
        if (@file_put_contents("theme/img/installers/".$image['filename'], $image['data']) === false) {
            return array('success' => false, 'message' => 'Logo fetched but could not be saved: theme/img/installers/ is not writable by the web server');
        }
        $logo = $image['filename'];

        $stmt = $this->mysqli->prepare("UPDATE installer SET name = ?, url = ?, logo = ?, color = ? WHERE id = ?");
        $stmt->bind_param("ssssi", $name, $url, $logo, $color, $id);
        $result = $stmt->execute();
        $stmt->close();

        $this->sync_system_logos($name, $logo);

        return array('success' => true, 'message' => 'Installer updated successfully');
    }

    /**
     * Delete an installer from the database
     * 
     * @param int $id The installer ID to delete
     * @return bool True if successful, false if installer doesn't exist or delete failed
     */
    public function delete($id)
    {
        $id = (int) $id;
        if ($id <= 0 || !$this->exists_by_id($id)) {
            return array('success' => false, 'message' => 'Installer not found');
        }

        $stmt = $this->mysqli->prepare("DELETE FROM installer WHERE id = ?");
        $stmt->bind_param("i", $id);
        $result = $stmt->execute();
        $stmt->close();

        return array('success' => true, 'message' => 'Installer deleted successfully');
    }

    /**
     * Extract the dominant color from an installer logo image
     * Analyzes the image and returns the most common non-black/white color
     * 
     * @param string $image_path Full path to the image file
     * @return string Hex color code (e.g., "#ff0000") or default color if image invalid
     */
    public function get_dominant_color($image_path) {
        if (!file_exists($image_path) || is_dir($image_path)) return $this->default_color;
        $info = getimagesize($image_path);

        if (!$info) return $this->default_color;
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $img = imagecreatefromjpeg($image_path); break;
            case IMAGETYPE_PNG:  $img = imagecreatefrompng($image_path);  break;
            case IMAGETYPE_GIF:  $img = imagecreatefromgif($image_path);  break;
            default: return $this->default_color;
        }
        $w = imagesx($img); $h = imagesy($img);
        $small = imagecreatetruecolor(16, 16);
        imagecopyresampled($small, $img, 0, 0, 0, 0, 16, 16, $w, $h);
        $colors = [];
        for ($x = 0; $x < 16; $x++) {
            for ($y = 0; $y < 16; $y++) {
                $rgb = imagecolorat($small, $x, $y);
                $c = imagecolorsforindex($small, $rgb);
                // Skip near-black or near-white
                if (($c['red'] < 30 && $c['green'] < 30 && $c['blue'] < 30) ||
                    ($c['red'] > 225 && $c['green'] > 225 && $c['blue'] > 225)) continue;
                $hex = sprintf("#%02x%02x%02x", $c['red'], $c['green'], $c['blue']);
                if (!isset($colors[$hex])) $colors[$hex] = 0;
                $colors[$hex]++;
            }
        }
        imagedestroy($img); imagedestroy($small);
        if (!$colors) return $this->default_color;
        arsort($colors);
        return key($colors);
    }

    public function fetch_installer_logo($url) {
        $this->fetch_log = array();
        $url = parse_url($url);
        if (isset($url['host'])) {
            $host = $url['host'];
            $host_parts = explode(".",$host);
            
            $i = 0;
            if ($host_parts[0] == "www") {
                $i++;
            }
            if (!isset($host_parts[$i])) return false;
                $filename = preg_replace('/[^A-Za-z0-9_\-]/', '', $host_parts[$i]);
            if ($filename === '') return false;
                
            $image_data = $this->getFaviconContent($url['host']);
            if ($image_data === false) {
                $url['host'] = str_replace("www.","",$url['host']);
                $image_data = $this->getFaviconContent($url['host']);
            }
            if ($image_data === false) {
                // Google has no favicon on record for this domain: ask the site itself
                $image_data = $this->getSiteFaviconContent($host);
            }

            if ($image_data !== false) {
            
                // Detect MIME type
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->buffer($image_data);
                
                // Determine file extension based on MIME type - only allow safe image types
                $allowed = array(
                    'image/jpeg' => '.jpg',
                    'image/png' => '.png',
                    'image/gif' => '.gif'
                );
                if (!isset($allowed[$mimeType])) return false;
                $extension = $allowed[$mimeType];

                // final filename and safe path
                $filename .= $extension;
                $filename = basename($filename); // ensure no path components
                return array(
                    'filename' => $filename,
                    'data' => $image_data
                );
            }
        }
        return false;
    }
    private function getFaviconContent($url) {

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, "https://t0.gstatic.com/faviconV2?client=SOCIAL&type=FAVICON&fallback_opts=TYPE,SIZE,URL&url=https://" . urlencode($url) . "&size=16");
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10); // 10s total transfer timeout
        curl_setopt($ch, CURLOPT_MAXFILESIZE, 1048576); // 1MB max
        $image = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $this->fetch_log[] = 'Google favicon for ' . $url . ': ' . ($image === false ? curl_error($ch) : 'HTTP ' . $httpCode);
        curl_close($ch);

        if ($httpCode == 200) { // Check if successful response
            return $image;
        } else {
            return false; // Or handle error as needed
        }
    }

    /**
     * Fetch a favicon directly from the installer's own website, used when
     * Google's favicon service has nothing for the domain.
     * Tries /favicon.ico first, then the icon links declared in the homepage.
     * Only returns data that is a JPEG, PNG or GIF image.
     *
     * @param string $host The website host, e.g. www.example.co.uk
     * @return string|false The image data, or false if none was found
     */
    private function getSiteFaviconContent($host)
    {
        // Hosts only: letters, digits, dots and hyphens
        if (!preg_match('/^[A-Za-z0-9.-]+$/', $host)) {
            return false;
        }

        foreach (array('https', 'http') as $scheme) {
            $base = $scheme . '://' . $host;

            // 1. The conventional location
            $response = $this->httpGet($base . '/favicon.ico');
            if ($response !== false && $this->isAllowedImage($response['body'])) {
                return $response['body'];
            }

            // 2. The icons declared in the homepage
            $response = $this->httpGet($base . '/');
            if ($response === false) {
                continue; // try the next scheme
            }
            foreach ($this->findIconLinks($response['body'], $response['url']) as $icon_url) {
                $icon = $this->httpGet($icon_url);
                if ($icon !== false && $this->isAllowedImage($icon['body'])) {
                    return $icon['body'];
                }
            }
            // The site answered: no need to try plain http as well
            return false;
        }
        return false;
    }

    /**
     * Find the icon URLs declared by <link rel="...icon..."> in an HTML page,
     * resolved against the page URL. Plain "icon" links come first, then
     * apple-touch-icon and any other icon links.
     *
     * @param string $html The page HTML
     * @param string $page_url The final URL the page was served from
     * @return array Absolute http(s) URLs
     */
    private function findIconLinks($html, $page_url)
    {
        if (trim($html) === '') {
            return array();
        }
        $doc = new DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $doc->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $preferred = array();
        $others = array();
        foreach ($doc->getElementsByTagName('link') as $link) {
            $rel = strtolower(' ' . $link->getAttribute('rel') . ' ');
            $href = trim($link->getAttribute('href'));
            if ($href === '' || strpos($rel, 'icon') === false) {
                continue;
            }
            $absolute = $this->resolveUrl($href, $page_url);
            if ($absolute === false) {
                continue;
            }
            if (preg_match('/\s(shortcut\s+)?icon\s/', $rel)) {
                $preferred[] = $absolute;
            } else {
                $others[] = $absolute;
            }
        }
        // At most a few attempts per site
        return array_slice(array_values(array_unique(array_merge($preferred, $others))), 0, 4);
    }

    /**
     * Resolve a link href against the URL of the page it appeared in.
     *
     * @param string $href The href attribute
     * @param string $page_url The page URL
     * @return string|false An absolute http(s) URL, or false
     */
    private function resolveUrl($href, $page_url)
    {
        $page = parse_url($page_url);
        if (!isset($page['scheme']) || !isset($page['host'])) {
            return false;
        }
        $origin = $page['scheme'] . '://' . $page['host'] . (isset($page['port']) ? ':' . $page['port'] : '');

        if (preg_match('#^https?://#i', $href)) {
            $url = $href;
        } elseif (substr($href, 0, 2) === '//') {
            $url = $page['scheme'] . ':' . $href;
        } elseif (substr($href, 0, 1) === '/') {
            $url = $origin . $href;
        } elseif (preg_match('#^[a-z][a-z0-9+.-]*:#i', $href)) {
            return false; // data:, javascript: and other schemes
        } else {
            $path = isset($page['path']) ? $page['path'] : '/';
            $dir = substr($path, 0, strrpos($path, '/') + 1);
            $url = $origin . $dir . $href;
        }
        return preg_match('#^https?://#i', $url) ? $url : false;
    }

    /**
     * Whether the data is an image of a type fetch_installer_logo() accepts.
     *
     * @param string $data The data
     * @return bool
     */
    private function isAllowedImage($data)
    {
        if (!is_string($data) || $data === '') {
            return false;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        return in_array($finfo->buffer($data), array('image/jpeg', 'image/png', 'image/gif'), true);
    }

    /**
     * GET a URL over http(s), following a few redirects, at most 1 MB.
     *
     * @param string $url The URL
     * @return array|false ['body' => ..., 'url' => final URL] on HTTP 200, else false
     */
    private function httpGet($url)
    {
        $max_bytes = 1048576; // 1MB
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
        curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_MAXFILESIZE, $max_bytes);
        // MAXFILESIZE only applies when the server sends a length: also stop streamed bodies
        curl_setopt($ch, CURLOPT_NOPROGRESS, false);
        curl_setopt($ch, CURLOPT_PROGRESSFUNCTION, function ($ch, $dl_total, $dl_now) use ($max_bytes) {
            return ($dl_now > $max_bytes) ? 1 : 0;
        });
        // Say plainly what we are: a browser-like user agent from a server gets a Cloudflare challenge (403)
        curl_setopt($ch, CURLOPT_USERAGENT, 'HeatpumpMonitor-favicon/1.0 (+https://heatpumpmonitor.org)');
        $body = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $final_url = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $error = curl_error($ch);
        curl_close($ch);

        if ($body === false || $http_code != 200) {
            $this->fetch_log[] = $url . ': ' . ($body === false ? $error : 'HTTP ' . $http_code);
            return false;
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $this->fetch_log[] = $url . ': HTTP 200, ' . $finfo->buffer($body) . ', ' . strlen($body) . ' bytes';
        return array('body' => $body, 'url' => $final_url);
    }
}