<?php

/* ==============================================================
 *
 * SWI-Prolog task for Jobe.
 * Language ID: prolog
 * Run command: swipl -q -t halt -f prog.pl
 *
 * ==============================================================
 *
 * @copyright  2024 CodeRunner Contributors
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace Jobe;

class PrologTask extends LanguageTask
{
    public function __construct($filename, $input, $params)
    {
        parent::__construct($filename, $input, $params);
        $this->default_params['interpreterargs'] = ['-q', '-t', 'halt', '-f'];
        $this->default_params['cputime']         = 15;
        $this->default_params['memorylimit']     = 500;
    }

    public static function getVersionCommand()
    {
        return ['swipl --version 2>&1', '/SWI-Prolog version ([0-9.]+)/'];
    }

    public function compile()
    {
        $this->executableFileName = $this->sourceFileName;
    }

    public function defaultFileName($sourcecode)
    {
        return 'prog.pl';
    }

    public function getExecutablePath()
    {
        return '/usr/bin/swipl';
    }

    public function getTargetFile()
    {
        return $this->sourceFileName;
    }
}
