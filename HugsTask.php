<?php

/* ==============================================================
 *
 * Hugs 98 (Haskell 98 interpreter)
 * https://www.haskell.org/hugs/
 *
 * ==============================================================
 *
 * @copyright  2024 CodeRunner Contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace Jobe;

class HugsTask extends LanguageTask
{
    public function __construct($filename, $input, $params)
    {
        parent::__construct($filename, $input, $params);
    }

    public static function getVersionCommand()
    {
        // runhugs does not support --version; extract it from the interactive banner.
        return ["echo ':quit' | /usr/bin/hugs 2>&1", '/Version: (.*)/'];
    }

    public function compile()
    {
        // Hugs is interpreted — no separate compilation step.
        $this->executableFileName = $this->sourceFileName;
    }

    public function defaultFileName($sourcecode)
    {
        return 'prog.hs';
    }

    public function getExecutablePath()
    {
        return '/usr/bin/runhugs';
    }

    public function getTargetFile()
    {
        return $this->sourceFileName;
    }

    public function filteredStderr()
    {
        // runhugs in batch mode may emit "ERROR - ..." lines for type errors
        // and load messages. Surface these as-is; no banner lines appear in
        // batch mode so no additional filtering is required.
        return $this->stderr;
    }
}
