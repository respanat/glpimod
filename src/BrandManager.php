<?php

/**
 * -------------------------------------------------------------------------
 * glpimod - GLPI Mod (based on "UI Branding plugin for GLPI" by i-Vertix)
 * -------------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of glpimod, a derivative work of "UI Branding plugin for GLPI".
 *
 * "UI Branding plugin for GLPI" is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * "UI Branding plugin for GLPI" is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with "UI Branding plugin for GLPI". If not, see <http://www.gnu.org/licenses/>.
 * -------------------------------------------------------------------------
 * @copyright Copyright (C) 2025-2026 by i-Vertix/PGUM (original plugin).
 * @copyright Copyright (C) 2026 by Ramiro España (glpimod modifications).
 * @license   GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link      https://github.com/respanat/glpimod
 * @link      https://github.com/i-Vertix/glpi-modifications (original)
 * -------------------------------------------------------------------------
 */

namespace GlpiPlugin\Glpimod;

use Plugin;
use Session;
use Toolbox;

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access directly to this file");
}

class BrandManager
{

    public const FILES_DIR = GLPI_PLUGIN_DOC_DIR . "/glpimod";
    public const BACKUP_DIR = self::FILES_DIR . "/backups";
    public const IMAGES_DIR = self::FILES_DIR . "/images";
    public const VARIANTS_DIR = self::IMAGES_DIR . "/variants";

    /**
     * GLPI ships every logo in three colour variants; the index matches the "active"/"backup" arrays.
     * black = for light backgrounds, white = for dark backgrounds (e.g. dark sidebar palettes), grey = neutral.
     */
    public const LOGO_VARIANTS = ['black', 'grey', 'white'];
    public const LOGO_RESOURCES = ['logo_s', 'logo_m', 'logo_l'];

    /** A background video above this size triggers a warning in the configuration page */
    public const VIDEO_WARNING_SIZE = 10 * 1024 * 1024;

    /**
     * Allowed MIME types per file extension (checked against the real file content on upload)
     */
    private const MIME_MAP = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'ico' => ['image/x-icon', 'image/vnd.microsoft.icon'],
        'mp4' => ['video/mp4'],
    ];
    public const IMAGE_RESOURCES = [
        /*
         * Something special about background.jpg:
         * (OBSOLETE - FOUND SOLUTION BELOW)
         * I tried to figure out several ways to not have to copy this beast into the public pics folder
         * but everything I tried did not work out due to the strict routing limitations of GLPI 11.
         * In GLPI 11 every php page load goes through the GLPI index/router and dismisses the request if not logged in
         * This makes a cache-optimized wrapper php script obsolete. It would have provided the .jpg from the webserver restricted files/_plugins directory.
         * There is also available a hook to integrate the plugin into the login page itself (Hooks::DISPLAY_LOGIN) but I did not want to
         * base64 encode the background image due to performance concerns (no browser caching of the (large) background image).
         * Other than that there is nothing I can actually do. Its not the best option to replace/delete from the glpi/public/pics folder, but here we are...
         * glpi/plugins/glpimod/public could also work out but as glpi does absolutely not want plugins to write in their own directory I keep the glpi/public/pics directory for now
         *
         * (UPDATE - CURRENT SOLUTION)
         * After having a hard time believing there is no such thing as "public" scripts (not logged in) I stumbled upon the GLPI Firewall and the possibility
         * to add no_check (no login) strategies for plugin url patterns!
         * Currently this is implemented in the plugin_init_glpimod function inside setup.php.
         * I hope this little trick will also be available in future versions lol
         * otherwise I need to roll back to my previous solutions :(
         *
         */
        "background" => [
            "default" => "background.jpg",
            "current" => self::IMAGES_DIR . "/background.jpg",
//            "active" => GLPI_ROOT . "/public/pics/plugin_glpimod_background.jpg",
            "accept" => ["jpeg", "jpg"]
        ],
        // Optional login background video: no default file is shipped, it only exists once uploaded
        "background_video" => [
            "current" => self::IMAGES_DIR . "/background.mp4",
            "accept" => ["mp4"]
        ],
        "favicon" => [
            "default" => "favicon.ico",
            "current" => self::IMAGES_DIR . "/favicon.ico",
            "active" => GLPI_ROOT . "/public/pics/favicon.ico",
            "backup" => self::BACKUP_DIR . "/favicon.ico",
            "accept" => ["ico"]
        ],
        "logo_s" => [
            "default" => "logo-G-100.png",
            "current" => self::IMAGES_DIR . "/logo-G-100.png",
            "active" => [
                GLPI_ROOT . "/public/pics/logos/logo-G-100-black.png",
                GLPI_ROOT . "/public/pics/logos/logo-G-100-grey.png",
                GLPI_ROOT . "/public/pics/logos/logo-G-100-white.png",
            ],
            "backup" => [
                self::BACKUP_DIR . "/logo-G-100-black.png",
                self::BACKUP_DIR . "/logo-G-100-grey.png",
                self::BACKUP_DIR . "/logo-G-100-white.png",
            ],
            "accept" => ["png"]
        ],
        "logo_m" => [
            "default" => "logo-GLPI-100.png",
            "current" => self::IMAGES_DIR . "/logo-GLPI-100.png",
            "active" => [
                GLPI_ROOT . "/public/pics/logos/logo-GLPI-100-black.png",
                GLPI_ROOT . "/public/pics/logos/logo-GLPI-100-grey.png",
                GLPI_ROOT . "/public/pics/logos/logo-GLPI-100-white.png",
            ],
            "backup" => [
                self::BACKUP_DIR . "/logo-GLPI-100-black.png",
                self::BACKUP_DIR . "/logo-GLPI-100-grey.png",
                self::BACKUP_DIR . "/logo-GLPI-100-white.png",
            ],
            "accept" => ["png"]
        ],
        "logo_l" => [
            "default" => "logo-GLPI-250.png",
            "current" => self::IMAGES_DIR . "/logo-GLPI-250.png",
            "active" => [
                GLPI_ROOT . "/public/pics/logos/logo-GLPI-250-black.png",
                GLPI_ROOT . "/public/pics/logos/logo-GLPI-250-grey.png",
                GLPI_ROOT . "/public/pics/logos/logo-GLPI-250-white.png",
            ],
            "backup" => [
                self::BACKUP_DIR . "/logo-GLPI-250-black.png",
                self::BACKUP_DIR . "/logo-GLPI-250-grey.png",
                self::BACKUP_DIR . "/logo-GLPI-250-white.png",
            ],
            "accept" => ["png"]
        ],
    ];

    /**
     * @return bool
     */
    /**
     * Resources directory of the plugin (works when installed in plugins/ or marketplace/).
     *
     * @return string
     */
    public static function getResourceDir(): string
    {
        return Plugin::getPhpDir('glpimod') . "/resources";
    }

    private static function initModifiers(): bool
    {
        return copy(self::getResourceDir() . "/modifiers.ini", self::FILES_DIR . "/modifiers.ini");
    }

    /**
     * Installs the necessary parts for the plugin.
     *
     * This method creates required directories for files, backups, and images.
     * It also ensures the default image resources are installed and their backups are created.
     * Additionally, it installs title modification resources.
     *
     * @return void
     */
    public function install(): void
    {
        // create directories for files, backup and images
        $someDirCreated = false;
        if (!file_exists(self::FILES_DIR)) {
            if (!mkdir(self::FILES_DIR, 0755) && !is_dir(self::FILES_DIR)) {
                die(sprintf('Unable to create plugin directory (%s)', self::FILES_DIR));
            }
            $someDirCreated = true;
        }
        if (!file_exists(self::BACKUP_DIR)) {
            if (!mkdir(self::BACKUP_DIR, 0755) && !is_dir(self::BACKUP_DIR)) {
                die(sprintf('Unable to create plugin directory (%s)', self::BACKUP_DIR));
            }
            $someDirCreated = true;
        }
        if (!file_exists(self::IMAGES_DIR)) {
            if (!mkdir(self::IMAGES_DIR, 0755) && !is_dir(self::IMAGES_DIR)) {
                die(sprintf('Unable to create plugin directory (%s)', self::IMAGES_DIR));
            }
            $someDirCreated = true;
        }
        if ($someDirCreated) Session::addMessageAfterRedirect("✅ Created plugin directories");

        // handle default images
        $someResourceInstalled = false;
        $someBackupCreated = false;
        foreach (self::IMAGE_RESOURCES as $imageResource => $paths) {
            if (!file_exists($paths["current"]) && isset($paths["default"])) {
                if (!copy(self::getResourceDir() . "/images/" . $paths["default"], $paths["current"])) {
                    die("Unable to install $imageResource resource");
                }
                $someResourceInstalled = true;
            }

            // create backup
            if (isset($paths["backup"], $paths["active"])) {
                if (is_array($paths["backup"])) {
                    foreach ($paths["backup"] as $backupIndex => $backupPath) {
                        if (!file_exists($backupPath)) {
                            if (!copy($paths["active"][$backupIndex], $backupPath)) {
                                die("Unable to backup $imageResource resource ($backupIndex)");
                            }
                            $someBackupCreated = true;
                        }
                    }
                } else if (!file_exists($paths["backup"])) {
                    if (!copy($paths["active"], $paths["backup"])) {
                        die("Unable to backup $imageResource resource");
                    }
                    $someBackupCreated = true;
                }
            }
        }
        if ($someResourceInstalled) Session::addMessageAfterRedirect("✅ Installed image resources");
        if ($someBackupCreated) Session::addMessageAfterRedirect("✅ Created backups");

        if (!file_exists(self::FILES_DIR . "/modifiers.ini")) {
            if (!self::initModifiers()) {
                die("Unable to install modifiers");
            }
            Session::addMessageAfterRedirect("✅ Installed modifiers");
        }

        // updates from 1.7.0 or older: keep the logos/favicon on or off as they were
        $this->migrateBrandSettings();
    }

    /**
     * @return void
     */
    public function uninstall(): void
    {
        // since 1.8.0 GLPI files are not modified; only leftovers of older versions are put back
        foreach (array_keys(self::IMAGE_RESOURCES) as $resourceName) {
            $this->restoreLegacyResource($resourceName);
        }
        $this->disableLoginPageModifier();
        Session::addMessageAfterRedirect("♻️ Restored backups");
        // delete files
        Toolbox::deleteDir(self::FILES_DIR);
        Session::addMessageAfterRedirect("🗑️ Removed resources and backups");
    }

    /**
     * Checks if a backup exists for the specified resource.
     *
     * @param string $resourceName The name of the resource to check for a backup.
     * @return bool True if a backup exists for the specified resource, otherwise false.
     */
    public static function resourceBackupExists(string $resourceName): bool
    {
        if (!isset(self::IMAGE_RESOURCES[$resourceName]["backup"])) return false;
        if (is_array(self::IMAGE_RESOURCES[$resourceName]["backup"])) {
            return file_exists(self::IMAGE_RESOURCES[$resourceName]["backup"][0]);
        } else if (file_exists(self::IMAGE_RESOURCES[$resourceName]["backup"])) {
            return true;
        }
        return false;
    }

    /**
     * Checks if the active resource has been modified.
     *
     * This method determines whether a resource has been altered by verifying the checksum
     * (MD5 hash) of its active file(s) against its backup file(s). If backups do not exist,
     * or if checksum values differ, the resource is considered modified.
     *
     * @param string $resourceName The name of the resource to check.
     *
     * @return bool Returns true if the resource is modified; otherwise, false.
     */
    public static function isActiveResourceModified(string $resourceName): bool
    {
        if (!isset(self::IMAGE_RESOURCES[$resourceName]["active"], self::IMAGE_RESOURCES[$resourceName]["backup"])) return false;

        if (isset(self::IMAGE_RESOURCES[$resourceName]["backup"])) {
            // backups are made - check md5 hash of files
            if (is_array(self::IMAGE_RESOURCES[$resourceName]["active"])) {
                for ($i = 0, $iMax = count(self::IMAGE_RESOURCES[$resourceName]["active"]); $i < $iMax; $i++) {
                    // if active file does not exist resource is not modified
                    if (!file_exists(self::IMAGE_RESOURCES[$resourceName]["active"][$i])) continue;
                    // if backup file does not exist (user deleted backup folder) we say it is modified
                    if (!file_exists(self::IMAGE_RESOURCES[$resourceName]["backup"][$i])) return true;
                    // compare file hashes
                    if (md5_file(self::IMAGE_RESOURCES[$resourceName]["active"][$i]) !== md5_file(self::IMAGE_RESOURCES[$resourceName]["backup"][$i])) return true;
                }
                return false;
            } else {
                if (!file_exists(self::IMAGE_RESOURCES[$resourceName]["active"])) return false;
                if (!file_exists(self::IMAGE_RESOURCES[$resourceName]["backup"])) return true;
                return md5_file(self::IMAGE_RESOURCES[$resourceName]["active"]) !== md5_file(self::IMAGE_RESOURCES[$resourceName]["backup"]);
            }
        } else if (is_array(self::IMAGE_RESOURCES[$resourceName]["active"])) {
            if (!isset(self::IMAGE_RESOURCES[$resourceName]["active"][0])) return false;
            return file_exists(self::IMAGE_RESOURCES[$resourceName]["active"][0]);
        } else return file_exists(self::IMAGE_RESOURCES[$resourceName]["active"]);
    }

    /**
     * Restores the specified resource to its original state.
     *
     * This method restores a resource by copying backup files to their corresponding active files. If backups
     * are not available, the active files are removed instead.
     *
     * @param string $resourceName The name of the resource to restore.
     *
     * @return void
     */
    public function restoreResource(string $resourceName): void
    {
        if (!isset(self::IMAGE_RESOURCES[$resourceName]["active"])) return;
        if (isset(self::IMAGE_RESOURCES[$resourceName]["backup"])) {
            if (is_array(self::IMAGE_RESOURCES[$resourceName]["active"])) {
                // restore multiple files
                for ($i = 0, $iMax = count(self::IMAGE_RESOURCES[$resourceName]["active"]); $i < $iMax; $i++) {
                    // skip if backup does not exist
                    if (!file_exists(self::IMAGE_RESOURCES[$resourceName]["backup"][$i])) continue;
                    copy(self::IMAGE_RESOURCES[$resourceName]["backup"][$i], self::IMAGE_RESOURCES[$resourceName]["active"][$i]);
                }
            } else {
                // restore a single file
                if (!file_exists(self::IMAGE_RESOURCES[$resourceName]["backup"])) return;
                copy(self::IMAGE_RESOURCES[$resourceName]["backup"], self::IMAGE_RESOURCES[$resourceName]["active"]);
            }
        } else if (is_array(self::IMAGE_RESOURCES[$resourceName]["active"])) {
            // files have no backup - remove all active files
            foreach (self::IMAGE_RESOURCES[$resourceName]["active"] as $activeFile) {
                unlink($activeFile);
            }
        } else {
            // file has no backup - remove the active file
            unlink(self::IMAGE_RESOURCES[$resourceName]["active"]);
        }
    }

    /**
     * Applies the current version of the resource to its active location.
     *
     * This method copies the current version of the specified resource to its active file(s),
     * overwriting the existing active resource.
     *
     * @param string $resourceName The name of the resource to apply.
     *
     * @return void
     */
    public function applyResource(string $resourceName): void
    {
        if (!isset(self::IMAGE_RESOURCES[$resourceName]["active"])) return;
        if (is_array(self::IMAGE_RESOURCES[$resourceName]["active"])) {
            foreach (self::IMAGE_RESOURCES[$resourceName]["active"] as $index => $activeFile) {
                // a colour-specific logo overrides the main logo for that variant
                $variant = self::LOGO_VARIANTS[$index] ?? null;
                $source = ($variant !== null && self::hasLogoVariant($resourceName, $variant))
                    ? self::getLogoVariantPath($resourceName, $variant)
                    : self::IMAGE_RESOURCES[$resourceName]["current"];
                copy($source, $activeFile);
            }
        } else {
            copy(self::IMAGE_RESOURCES[$resourceName]["current"], self::IMAGE_RESOURCES[$resourceName]["active"]);
        }
    }

    /**
     * Handles the upload of a resource file.
     *
     * This method uploads a file resource to a predefined path associated with the resource name.
     * It validates the file's type, checks for any upload errors, and ensures the file is moved
     * to the correct location if all conditions are met.
     *
     * @param string $resourceName The name of the resource where the file will be uploaded.
     * @param array $file The file data (including 'tmp_name', 'name', 'error', etc.) from the upload.
     * @return bool Returns true if the file was successfully uploaded; otherwise, false.
     */
    public function uploadResource(string $resourceName, array $file): bool
    {
        if (!isset(self::IMAGE_RESOURCES[$resourceName])) return false;
        return $this->storeUpload($file, self::IMAGE_RESOURCES[$resourceName]["accept"], self::IMAGE_RESOURCES[$resourceName]["current"]);
    }

    /**
     * Validates an uploaded file (upload error, extension and real MIME type) and moves it to its destination.
     *
     * @param array $file Uploaded file data from $_FILES.
     * @param string[] $accept Accepted extensions.
     * @param string $destination Destination path.
     * @return bool
     */
    private function storeUpload(array $file, array $accept, string $destination): bool
    {
        if (!isset($file["tmp_name"]) || $file["tmp_name"] === '') return false;
        if (isset($file["error"]) && $file["error"] !== UPLOAD_ERR_OK) {
            $reason = in_array($file["error"], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                ? __('the file exceeds the maximum upload size of the server', 'glpimod')
                : __('invalid file', 'glpimod');
            Session::addMessageAfterRedirect(sprintf(__('Upload of %1$s failed: %2$s', 'glpimod'), $file["name"], $reason), false, ERROR);
            return false;
        }

        $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        if (!in_array($extension, $accept, true)) {
            Session::addMessageAfterRedirect(sprintf(__('%1$s was rejected: only %2$s files are accepted', 'glpimod'), $file["name"], implode(", ", $accept)), false, ERROR);
            return false;
        }
        $mime = mime_content_type($file["tmp_name"]);
        if (isset(self::MIME_MAP[$extension]) && !in_array($mime, self::MIME_MAP[$extension], true)) {
            Session::addMessageAfterRedirect(sprintf(__('%1$s was rejected: its content (%2$s) does not match the .%3$s extension', 'glpimod'), $file["name"], $mime ?: "?", $extension), false, ERROR);
            return false;
        }
        $dir = dirname($destination);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            Session::addMessageAfterRedirect(sprintf(__('Upload of %1$s failed: %2$s', 'glpimod'), $file["name"], $dir), false, ERROR);
            return false;
        }
        if (!move_uploaded_file($file["tmp_name"], $destination)) {
            Session::addMessageAfterRedirect(sprintf(__('Upload of %1$s failed: %2$s', 'glpimod'), $file["name"], __('could not be saved', 'glpimod')), false, ERROR);
            return false;
        }
        return true;
    }

    /**
     * Path of the colour-specific file of a logo (whether it exists or not).
     */
    public static function getLogoVariantPath(string $resourceName, string $variant): string
    {
        $index = array_search($variant, self::LOGO_VARIANTS, true);
        $active = self::IMAGE_RESOURCES[$resourceName]["active"][$index];
        return self::VARIANTS_DIR . "/" . basename($active);
    }

    /**
     * Checks whether a colour-specific file has been uploaded for a logo.
     */
    public static function hasLogoVariant(string $resourceName, string $variant): bool
    {
        if (!in_array($resourceName, self::LOGO_RESOURCES, true) || !in_array($variant, self::LOGO_VARIANTS, true)) {
            return false;
        }
        return file_exists(self::getLogoVariantPath($resourceName, $variant));
    }

    /**
     * Uploads a colour-specific file for a logo.
     */
    public function uploadLogoVariant(string $resourceName, string $variant, array $file): bool
    {
        if (!in_array($resourceName, self::LOGO_RESOURCES, true) || !in_array($variant, self::LOGO_VARIANTS, true)) {
            return false;
        }
        return $this->storeUpload($file, self::IMAGE_RESOURCES[$resourceName]["accept"], self::getLogoVariantPath($resourceName, $variant));
    }

    /**
     * Removes a colour-specific file: that variant goes back to using the main logo.
     */
    public function deleteLogoVariant(string $resourceName, string $variant): bool
    {
        if (!self::hasLogoVariant($resourceName, $variant)) {
            return false;
        }
        return unlink(self::getLogoVariantPath($resourceName, $variant));
    }

    /**
     * Removes the uploaded background video: the login page falls back to the background image.
     */
    public function deleteBackgroundVideo(): bool
    {
        if (!self::hasBackgroundVideo()) {
            return false;
        }
        return unlink(self::IMAGE_RESOURCES["background_video"]["current"]);
    }

    /**
     * Basic information about the current file of a resource, for the configuration page.
     *
     * @return array{exists: bool, size: int, version: int, size_label: string}
     */
    public static function getResourceInfo(string $resourceName, ?string $variant = null): array
    {
        $file = $variant !== null
            ? self::getLogoVariantPath($resourceName, $variant)
            : (self::IMAGE_RESOURCES[$resourceName]["current"] ?? '');
        $exists = $file !== '' && file_exists($file);
        return [
            'exists' => $exists,
            'size' => $exists ? (int) filesize($file) : 0,
            'version' => $exists ? (int) filemtime($file) : 0,
            'size_label' => $exists ? Toolbox::getSize((int) filesize($file)) : '',
        ];
    }

    /**
     * Checks whether a login background video has been uploaded.
     *
     * @return bool
     */
    public static function hasBackgroundVideo(): bool
    {
        return file_exists(self::IMAGE_RESOURCES["background_video"]["current"]);
    }

    /**
     * Updates the title by saving it to a designated resource file.
     *
     * This method writes the provided title to a file after applying the necessary escape functions
     * to ensure the content is safe for storage.
     *
     * @param string $title The new title to save.
     *
     * @return void This method does not return a value.
     */
    public function changeTitle(string $title): void
    {
        if (!file_exists(self::FILES_DIR . "/modifiers.ini") && !self::initModifiers()) {
            return;
        }
        $ini = parse_ini_file(self::FILES_DIR . "/modifiers.ini");
        if ($ini === false) {
            /** @noinspection PhpArrayIndexImmediatelyRewrittenInspection */
            $ini = ["title" => "GLPI", "login" => "false"];
        }
        $ini["title"] = htmlescape($title);
        $iniString = [];
        foreach ($ini as $key => $value) {
            $iniString[] = "$key=$value";
        }
        file_put_contents(self::FILES_DIR . "/modifiers.ini", implode("\n", $iniString));
    }

    /**
     * Retrieves the current title.
     *
     * This method fetches the title from the designated resource file. If the file
     * is not accessible or its content is unavailable, a default value is returned.
     *
     * @return string Returns the current title of the resource, or a default value if unavailable.
     */
    public static function getCurrentTitle(): string
    {
        if (!file_exists(self::FILES_DIR . "/modifiers.ini") && !self::initModifiers()) {
            return "GLPI";
        }
        $ini = parse_ini_file(self::FILES_DIR . "/modifiers.ini");
        if ($ini === false) return false;
        if (!isset($ini["title"])) {
            self::initModifiers();
            return "GLPI";
        }
        return $ini["title"];
    }

    /**
     * Checks if the login page has been modified by verifying the relevant configuration in the modifiers.ini file.
     *
     * @return bool Returns true if the login page is flagged as modified, or false otherwise.
     */
    public static function isLoginPageModified(): bool
    {
        if (!file_exists(self::FILES_DIR . "/modifiers.ini") && !self::initModifiers()) {
            return false;
        }
        $ini = parse_ini_file(self::FILES_DIR . "/modifiers.ini");
        if ($ini === false) return false;
        if (!isset($ini["login"])) {
            self::initModifiers();
            return false;
        }
        return $ini["login"] === "1";
    }

    /**
     * Applies modifications to the login page by updating the modifiers.ini file.
     * If the file does not exist or cannot be parsed, it initializes the configuration
     * with default values and flags the login page as modified.
     *
     * @return void
     */
    public function applyLoginPageModifier(): void
    {
        if (!file_exists(self::FILES_DIR . "/modifiers.ini") && !self::initModifiers()) {
            return;
        }
        $ini = parse_ini_file(self::FILES_DIR . "/modifiers.ini");
        if ($ini === false) {
            /** @noinspection PhpArrayIndexImmediatelyRewrittenInspection */
            $ini = ["title" => "GLPI", "login" => "1"];
        }
        $ini["login"] = "1";
        $iniString = [];
        foreach ($ini as $key => $value) {
            $iniString[] = "$key=$value";
        }
        file_put_contents(self::FILES_DIR . "/modifiers.ini", implode("\n", $iniString));
    }

    /**
     * Disables the login page modification by updating the related configuration in the modifiers.ini file.
     *
     * @return void
     */
    public function disableLoginPageModifier(): void
    {
        if (!file_exists(self::FILES_DIR . "/modifiers.ini") && !self::initModifiers()) {
            return;
        }
        $ini = parse_ini_file(self::FILES_DIR . "/modifiers.ini");
        if ($ini === false) {
            /** @noinspection PhpArrayIndexImmediatelyRewrittenInspection */
            $ini = ["title" => "GLPI", "login" => "0"];
        }
        $ini["login"] = "0";
        $iniString = [];
        foreach ($ini as $key => $value) {
            $iniString[] = "$key=$value";
        }
        file_put_contents(self::FILES_DIR . "/modifiers.ini", implode("\n", $iniString));
    }

	/**
 * Set login box opacity (0.05 - 1.0)
 */
public function setLoginOpacity(float $opacity): void
{
    if ($opacity < 0.05 || $opacity > 1.0) return;
    
    if (!file_exists(self::FILES_DIR . "/modifiers.ini") && !self::initModifiers()) {
        return;
    }
    
    $ini = parse_ini_file(self::FILES_DIR . "/modifiers.ini") ?: [];
    $ini["login_opacity"] = number_format($opacity, 2);
    
    $iniString = [];
    foreach ($ini as $key => $value) {
        $iniString[] = "$key=$value";
    }
    file_put_contents(self::FILES_DIR . "/modifiers.ini", implode("\n", $iniString));
}

/**
 * Get current login opacity
 */
public static function getLoginOpacity(): string
{
    if (!file_exists(self::FILES_DIR . "/modifiers.ini") && !self::initModifiers()) {
        return "0.65";
    }
    $ini = parse_ini_file(self::FILES_DIR . "/modifiers.ini") ?: [];
    return $ini["login_opacity"] ?? "0.65";
}


    // ------------------------------------------------------------------ logos and favicon (served by the plugin)

    /*
     * Since 1.8.0 glpimod no longer copies the logos and the favicon over GLPI files (public/pics):
     * every GLPI update put the originals back, and the GLPI code must not be writable by the web server.
     * Logos are replaced through the GLPI CSS variables (public/css/glpimod_logos.css) and the favicon
     * through public/glpimod_favicon.js, both pointing to public/brand.php.
     * The on/off state is stored in modifiers.ini (custom_logos, custom_favicon).
     */

    /**
     * Whether the custom logos are enabled.
     */
    public static function isCustomLogosEnabled(): bool
    {
        $value = self::getModifier('custom_logos');
        if ($value === '') {
            // not saved yet (installs from 1.7.0 or older): enabled if the old copy is still in place
            foreach (self::LOGO_RESOURCES as $logo) {
                if (self::isLegacyCopyApplied($logo)) {
                    return true;
                }
            }
            return false;
        }
        return $value === '1';
    }

    /**
     * Whether the custom favicon is enabled.
     */
    public static function isCustomFaviconEnabled(): bool
    {
        $value = self::getModifier('custom_favicon');
        if ($value === '') {
            return self::isLegacyCopyApplied('favicon');
        }
        return $value === '1';
    }

    /**
     * File served by public/brand.php for a logo or the favicon: the colour variant if one was uploaded,
     * otherwise the main file. Null for anything else.
     */
    public static function getBrandFile(string $resourceName, string $variant = ''): ?string
    {
        if ($resourceName !== 'favicon' && !in_array($resourceName, self::LOGO_RESOURCES, true)) {
            return null;
        }
        if ($variant !== '' && in_array($variant, self::LOGO_VARIANTS, true) && self::hasLogoVariant($resourceName, $variant)) {
            return self::getLogoVariantPath($resourceName, $variant);
        }
        return self::IMAGE_RESOURCES[$resourceName]['current'];
    }

    /**
     * Whether a GLPI file still holds the copy made by glpimod 1.7.0 or older.
     */
    public static function isLegacyCopyApplied(string $resourceName): bool
    {
        if (!isset(self::IMAGE_RESOURCES[$resourceName]['active'])) {
            return false;
        }
        return self::getLegacyCopies($resourceName) !== [];
    }

    /**
     * GLPI files that still hold a glpimod copy, with their backup: [[active, backup], ...].
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private static function getLegacyCopies(string $resourceName): array
    {
        $paths = self::IMAGE_RESOURCES[$resourceName];
        $actives = (array) $paths['active'];
        $backups = (array) ($paths['backup'] ?? []);
        $copies = [];
        foreach ($actives as $index => $activeFile) {
            $variant = is_array($paths['active']) ? (self::LOGO_VARIANTS[$index] ?? '') : '';
            $source = self::getBrandFile($resourceName, $variant);
            if ($source === null || !file_exists($activeFile) || !file_exists($source)) {
                continue;
            }
            if (md5_file($activeFile) === md5_file($source)) {
                $copies[] = [$activeFile, $backups[$index] ?? ''];
            }
        }
        return $copies;
    }

    /**
     * Puts back the original GLPI files that glpimod 1.7.0 or older overwrote, when possible.
     * GLPI files are normally not writable by the web server: then a warning explains what to do.
     */
    public function restoreLegacyResource(string $resourceName): void
    {
        if (!isset(self::IMAGE_RESOURCES[$resourceName]['active'])) {
            return;
        }
        foreach (self::getLegacyCopies($resourceName) as [$activeFile, $backupFile]) {
            if ($backupFile !== '' && file_exists($backupFile) && is_writable($activeFile) && @copy($backupFile, $activeFile)) {
                continue;
            }
            Session::addMessageAfterRedirect(
                sprintf(
                    __('%s still has the image copied by an older version of glpimod. Put back the original GLPI file (or reinstall GLPI files) to remove it.', 'glpimod'),
                    $activeFile
                ),
                false,
                WARNING
            );
        }
    }

    /**
     * Stores the current on/off state of logos and favicon, so the old file comparison is no longer needed.
     */
    public function migrateBrandSettings(): void
    {
        $values = [];
        if (self::getModifier('custom_logos') === '') {
            $values['custom_logos'] = self::isCustomLogosEnabled() ? '1' : '0';
        }
        if (self::getModifier('custom_favicon') === '') {
            $values['custom_favicon'] = self::isCustomFaviconEnabled() ? '1' : '0';
        }
        if ($values !== []) {
            $this->setModifiers($values);
        }
    }

    // ------------------------------------------------------------------ generic settings (modifiers.ini)

    /**
     * Reads a setting from modifiers.ini.
     */
    public static function getModifier(string $key, string $default = ''): string
    {
        $file = self::FILES_DIR . "/modifiers.ini";
        if (!file_exists($file)) {
            return $default;
        }
        $ini = parse_ini_file($file) ?: [];
        return isset($ini[$key]) ? (string) $ini[$key] : $default;
    }

    /**
     * Writes several settings to modifiers.ini (values must be simple tokens: letters, digits, dot, dash, comma).
     *
     * @param array<string, string> $values
     */
    public function setModifiers(array $values): void
    {
        $file = self::FILES_DIR . "/modifiers.ini";
        if (!file_exists($file) && !self::initModifiers()) {
            return;
        }
        $ini = parse_ini_file($file) ?: [];
        foreach ($values as $key => $value) {
            $ini[$key] = preg_replace('/[^A-Za-z0-9._,-]/', '', (string) $value);
        }
        $lines = [];
        foreach ($ini as $key => $value) {
            $lines[] = "$key=$value";
        }
        file_put_contents($file, implode("\n", $lines));
    }

    /** Seasonal themes of the self-service home page (same ids and order as public/helpdesk_scene.js) */
    public const HELPDESK_THEMES = [
        'christmas', 'candelaria', 'carnival', 'january_festivals', 'womens_day', 'rest_week', 'mothers_day',
        'fathers_day', 'independence', 'kites', 'love_friendship', 'halloween', 'cartagena',
        // United States
        'valentines', 'st_patricks', 'memorial_day', 'us_independence', 'thanksgiving',
    ];

    /** Themes added in 1.7.0: enabled automatically for calendars saved with an older version */
    public const HELPDESK_THEMES_US = ['valentines', 'st_patricks', 'memorial_day', 'us_independence', 'thanksgiving'];

    /**
     * Settings of the self-service home page (real clock and seasonal themes).
     *
     * season: "none", "auto" (calendar) or a theme id (fixed theme).
     * seasons: themes enabled for the automatic calendar.
     *
     * @return array{clock: bool, clock_format: string, season: string, seasons: string[], effects: array{snow: bool, lights: bool, decor: bool}}
     */
    public static function getHelpdeskSettings(): array
    {
        $season = self::getModifier('season', 'none');
        if (!in_array($season, array_merge(['none', 'auto'], self::HELPDESK_THEMES), true)) {
            $season = 'none';
        }
        $saved = explode(',', self::getModifier('seasons', implode(',', self::HELPDESK_THEMES)));
        if (self::getModifier('seasons_us', '') === '') {
            // calendar saved before the United States themes existed: include them
            $saved = array_merge($saved, self::HELPDESK_THEMES_US);
        }
        $enabled = array_values(array_intersect(self::HELPDESK_THEMES, $saved));
        // fx_* keys; xmas_* are the names used by version 1.4.0
        $flag = static fn(string $key, string $old) => self::getModifier($key, self::getModifier($old, '1')) === '1';
        return [
            'clock' => self::getModifier('helpdesk_clock', '0') === '1',
            'clock_format' => self::getModifier('clock_format', '12') === '24' ? '24' : '12',
            'season' => $season,
            'seasons' => $enabled,
            'effects' => [
                'snow' => $flag('fx_particles', 'xmas_snow'),
                'lights' => $flag('fx_top', 'xmas_lights'),
                'decor' => $flag('fx_decor', 'xmas_decor'),
            ],
        ];
    }

    /**
     * True when something has to be loaded on the self-service home page.
     */
    public static function isHelpdeskSceneEnabled(): bool
    {
        $settings = self::getHelpdeskSettings();
        return $settings['clock'] || $settings['season'] !== 'none';
    }
}
